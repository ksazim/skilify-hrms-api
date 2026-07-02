<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

use App\Models\User;
use App\Models\Employee;
use App\Models\CompanyEmployee;
use App\Models\EmployeeSalary;
use App\Models\EmployeeAddress;
use App\Models\EmployeeEmergencyContact;
use App\Models\EmployeeDocument;

class EmployeeController extends Controller
{
    public function list(Request $request)
    {
        try {
            $page  = $request->input('page',  1);
            $limit = $request->input('limit', 10);

            $query = Employee::with(['user', 'jobDetail']);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%');
                });
            }

            if ($request->filled('status')) {
                // FIX: status lives on the employees table, not users
                $query->where('status', $request->status);
            }

            if ($request->filled('date')) {
                $query->whereDate('created_at', $request->date);
            }

            if ($request->filled('sort_by')) {
                $order = $request->input('sort_order', 'desc');
                $query->orderBy($request->sort_by, $order);
            } else {
                $query->latest();
            }

            $paginated = $query->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'list' => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'total_pages'  => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                    'per_page'     => $paginated->perPage(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // SINGLE
    // ─────────────────────────────────────────────────────────────────
    public function single($id)
    {
        try {
            $employee = Employee::with([
                'user',
                'user.roles',
                'jobDetail.department',
                'jobDetail.designation',
                'salary',
                'address',
                'emergencyContacts',
                'documents',
            ])->find($id);

            if (!$employee) {
                return response()->json(['message' => 'Employee not found'], 404);
            }

            return response()->json($employee, 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // SAVE STEP  (create flow — POST /employees/save-step)
    // FIX: step 2 was missing company_id and branch_id entirely.
    // FIX: step 1 updateOrCreate with id=null creates a new record each
    //      time because null never matches. Added null-guard.
    // FIX: password update must NOT overwrite with null when blank.
    // FIX: step 5 photo upload was missing.
    // FIX: emergency contacts were not saved in step 4.
    // ─────────────────────────────────────────────────────────────────
    public function saveStep(Request $request)
    {
        DB::beginTransaction();

        try {
            $step = (int) $request->input('step');

            // ── STEP 1 ────────────────────────────────────────────────
            if ($step === 1) {

                $validator = Validator::make($request->all(), [
                    'name'  => 'required|string|max:255',
                    'email' => 'required|email|max:255',
                    'phone' => 'required|string|max:30',
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'message' => 'Validation failed',
                        'errors'  => $validator->errors(),
                    ], 422);
                }

                // FIX: only search by id when a real id is provided,
                // otherwise always create a new user.
                $userId = $request->input('user_id') ?: null;

                $userData = [
                    'name'   => $request->name,
                    'email'  => $request->email,
                    'phone'  => $request->phone,
                    'status' => $request->input('status', 'active'),
                ];

                // FIX: only update password when a value is provided
                if ($request->filled('password')) {
                    $userData['password'] = Hash::make($request->password);
                }

                if ($userId) {
                    $user = User::findOrFail($userId);
                    $user->update($userData);
                } else {
                    // New user — password required on creation
                    if (!$request->filled('password')) {
                        $userData['password'] = Hash::make('changeme123');
                    }
                    $user = User::create($userData);
                }

                if ($request->filled('role')) {
                    $user->syncRoles([$request->role]);
                }

                // FIX: same null-guard for employee_id
                $employeeId = $request->input('employee_id') ?: null;

                $employeeData = [
                    'user_id'     => $user->id,
                    'employee_id' => $request->input('employee_code')
                                        ?: 'EMP-' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                    'joining_date' => $request->joining_date,
                    'form_step'   => 1,
                ];

                if ($employeeId) {
                    $employee = Employee::findOrFail($employeeId);
                    $employee->update($employeeData);
                } else {
                    $employee = Employee::create($employeeData);
                }

                DB::commit();

                return response()->json([
                    'message'     => 'Step 1 saved',
                    'employee_id' => $employee->id,
                    'user_id'     => $user->id,
                ], 200);
            }

            // ── STEP 2 ────────────────────────────────────────────────
            // FIX: company_id and branch_id were missing from the upsert.
            if ($step === 2) {

                $employeeId = $request->input('employee_id');

                if (!$employeeId) {
                    return response()->json([
                        'message' => 'employee_id is required for step 2',
                    ], 422);
                }

                CompanyEmployee::updateOrCreate(
                    ['employee_id' => $employeeId],
                    [
                        'company_id'           => $request->input('company_id'),
                        'branch_id'            => $request->input('branch_id'),
                        'department_id'        => $request->input('department_id'),
                        'company_role_id'      => $request->input('designation_id'),
                        'reporting_manager_id' => $request->input('reporting_manager_id'),
                        'work_type'            => $request->input('work_type'),
                    ]
                );

                Employee::where('id', $employeeId)->update(['form_step' => 2]);

                DB::commit();

                return response()->json(['message' => 'Step 2 saved'], 200);
            }

            // ── STEP 3 ────────────────────────────────────────────────
            if ($step === 3) {

                $employeeId = $request->input('employee_id');

                if (!$employeeId) {
                    return response()->json([
                        'message' => 'employee_id is required for step 3',
                    ], 422);
                }

                EmployeeSalary::updateOrCreate(
                    ['employee_id' => $employeeId],
                    [
                        'basic_salary'      => $request->input('basic_salary',      0),
                        'house_rent'        => $request->input('house_rent',         0),
                        'medical_allowance' => $request->input('medical_allowance',  0),
                    ]
                );

                Employee::where('id', $employeeId)->update(['form_step' => 3]);

                DB::commit();

                return response()->json(['message' => 'Step 3 saved'], 200);
            }

            // ── STEP 4 ────────────────────────────────────────────────
            // FIX: emergency contacts were not handled here at all.
            if ($step === 4) {

                $employeeId = $request->input('employee_id');

                if (!$employeeId) {
                    return response()->json([
                        'message' => 'employee_id is required for step 4',
                    ], 422);
                }

                EmployeeAddress::updateOrCreate(
                    ['employee_id' => $employeeId],
                    [
                        'present_address'   => $request->input('present_address',   ''),
                        'permanent_address' => $request->input('permanent_address', ''),
                    ]
                );

                // FIX: save emergency contacts during step 4 (replace strategy)
                if ($request->filled('emergency_contacts')) {
                    $contacts = is_string($request->emergency_contacts)
                        ? json_decode($request->emergency_contacts, true)
                        : $request->emergency_contacts;

                    if (is_array($contacts)) {
                        EmployeeEmergencyContact::where('employee_id', $employeeId)->delete();

                        foreach ($contacts as $contact) {
                            if (!empty($contact['name'])) {
                                EmployeeEmergencyContact::create([
                                    'employee_id'  => $employeeId,
                                    'name'         => $contact['name'],
                                    'relationship' => $contact['relationship'] ?? '',
                                    'phone'        => $contact['phone']        ?? '',
                                ]);
                            }
                        }
                    }
                }

                Employee::where('id', $employeeId)->update(['form_step' => 4]);

                DB::commit();

                return response()->json(['message' => 'Step 4 saved'], 200);
            }

            // ── STEP 5 ────────────────────────────────────────────────
            // FIX: photo upload was missing from saveStep (only existed in update).
            if ($step === 5) {

                $employeeId = $request->input('employee_id');

                if (!$employeeId) {
                    return response()->json([
                        'message' => 'employee_id is required for step 5',
                    ], 422);
                }

                // Handle profile photo
                if ($request->hasFile('photo')) {
                    $photoPath = uploadFile($request->file('photo'), 'user');

                    $employee = Employee::with('user')->find($employeeId);
                    if ($employee && $employee->user) {
                        $employee->user->update(['photo' => $photoPath]);
                    }
                }

                // Handle multiple documents
                if ($request->hasFile('documents')) {
                    foreach ($request->file('documents') as $doc) {
                        $path = uploadFile($doc, 'employee');

                        EmployeeDocument::create([
                            'employee_id'   => $employeeId,
                            'document_type' => 'file',
                            'file_path'     => $path,
                        ]);
                    }
                }

                Employee::where('id', $employeeId)->update(['form_step' => 5]);

                DB::commit();

                return response()->json(['message' => 'Step 5 saved'], 200);
            }

            // Unknown step
            return response()->json(['message' => 'Invalid step provided'], 422);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // UPDATE STEP  (edit flow — POST /employees/{id}/step)
    // This is the per-step partial update used by the frontend in edit mode.
    // FIX: the original update() tried to write ALL fields from ALL steps
    //      in one shot, meaning every step save required name/email/etc.
    //      Now it dispatches per step, identical logic to saveStep but
    //      the employee record is always resolved from the URL {id}.
    // ─────────────────────────────────────────────────────────────────
    public function updateStep(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            $employee = Employee::findOrFail($id);
            $step     = (int) $request->input('step');

            // ── STEP 1 ────────────────────────────────────────────────
            if ($step === 1) {

                $validator = Validator::make($request->all(), [
                    'name'  => 'required|string|max:255',
                    'email' => 'required|email|max:255',
                    'phone' => 'required|string|max:30',
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'message' => 'Validation failed',
                        'errors'  => $validator->errors(),
                    ], 422);
                }

                $user = User::findOrFail($employee->user_id);

                $userData = [
                    'name'   => $request->name,
                    'email'  => $request->email,
                    'phone'  => $request->phone,
                    'status' => $request->input('status', $user->status),
                ];

                if ($request->filled('password')) {
                    $userData['password'] = Hash::make($request->password);
                }

                $user->update($userData);

                if ($request->filled('role')) {
                    $user->syncRoles([$request->role]);
                }

                $employee->update([
                    'employee_id'  => $request->input('employee_code', $employee->employee_id),
                    'joining_date' => $request->input('joining_date',  $employee->joining_date),
                ]);

                DB::commit();

                return response()->json([
                    'message'     => 'Step 1 updated',
                    'employee_id' => $employee->id,
                    'user_id'     => $user->id,
                ], 200);
            }

            // ── STEP 2 ────────────────────────────────────────────────
            if ($step === 2) {

                CompanyEmployee::updateOrCreate(
                    ['employee_id' => $employee->id],
                    [
                        'company_id'           => $request->input('company_id'),
                        'branch_id'            => $request->input('branch_id'),
                        'department_id'        => $request->input('department_id'),
                        'company_role_id'      => $request->input('designation_id'),
                        'reporting_manager_id' => $request->input('reporting_manager_id'),
                        'work_type'            => $request->input('work_type'),
                    ]
                );

                DB::commit();

                return response()->json(['message' => 'Step 2 updated'], 200);
            }

            // ── STEP 3 ────────────────────────────────────────────────
            if ($step === 3) {

                EmployeeSalary::updateOrCreate(
                    ['employee_id' => $employee->id],
                    [
                        'basic_salary'      => $request->input('basic_salary',      0),
                        'house_rent'        => $request->input('house_rent',         0),
                        'medical_allowance' => $request->input('medical_allowance',  0),
                    ]
                );

                DB::commit();

                return response()->json(['message' => 'Step 3 updated'], 200);
            }

            // ── STEP 4 ────────────────────────────────────────────────
            if ($step === 4) {

                EmployeeAddress::updateOrCreate(
                    ['employee_id' => $employee->id],
                    [
                        'present_address'   => $request->input('present_address',   ''),
                        'permanent_address' => $request->input('permanent_address', ''),
                    ]
                );

                if ($request->filled('emergency_contacts')) {
                    $contacts = is_string($request->emergency_contacts)
                        ? json_decode($request->emergency_contacts, true)
                        : $request->emergency_contacts;

                    if (is_array($contacts)) {
                        EmployeeEmergencyContact::where('employee_id', $employee->id)->delete();

                        foreach ($contacts as $contact) {
                            if (!empty($contact['name'])) {
                                EmployeeEmergencyContact::create([
                                    'employee_id'  => $employee->id,
                                    'name'         => $contact['name'],
                                    'relationship' => $contact['relationship'] ?? '',
                                    'phone'        => $contact['phone']        ?? '',
                                ]);
                            }
                        }
                    }
                }

                DB::commit();

                return response()->json(['message' => 'Step 4 updated'], 200);
            }

            // ── STEP 5 ────────────────────────────────────────────────
            if ($step === 5) {

                if ($request->hasFile('photo')) {
                    $photoPath = uploadFile($request->file('photo'), 'user');
                    $user = User::find($employee->user_id);
                    if ($user) {
                        $user->update(['photo' => $photoPath]);
                    }
                }

                if ($request->hasFile('documents')) {
                    foreach ($request->file('documents') as $doc) {
                        $path = uploadFile($doc, 'employee');

                        EmployeeDocument::create([
                            'employee_id'   => $employee->id,
                            'document_type' => 'file',
                            'file_path'     => $path,
                        ]);
                    }
                }

                DB::commit();

                return response()->json(['message' => 'Step 5 updated'], 200);
            }

            return response()->json(['message' => 'Invalid step provided'], 422);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // SUBMIT FINAL
    // FIX: relationship names made consistent with single() eager loads.
    // ─────────────────────────────────────────────────────────────────
    public function submitFinal(Request $request)
    {
        try {
            $employee = Employee::with(['jobDetail', 'salary'])
                ->find($request->employee_id);

            if (!$employee) {
                return response()->json(['message' => 'Employee not found'], 404);
            }

            if (!$employee->jobDetail || !$employee->salary) {
                return response()->json(['message' => 'Incomplete form — job details and salary are required.'], 422);
            }

            $employee->update([
                'form_status' => 'completed',
                'status'      => 'active',
            ]);

            return response()->json(['message' => 'Employee created successfully!'], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // DESTROY (soft delete)
    // ─────────────────────────────────────────────────────────────────
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $employee = Employee::find($id);

            if (!$employee) {
                return response()->json(['message' => 'Employee not found'], 404);
            }

            $employee->delete();

            $user = User::find($employee->user_id);
            if ($user) {
                $user->update(['status' => 'inactive']);
            }

            DB::commit();

            return response()->json(['message' => 'Employee deleted successfully!'], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // RESTORE
    // ─────────────────────────────────────────────────────────────────
    public function restore($id)
    {
        try {
            $employee = Employee::withTrashed()->find($id);

            if (!$employee) {
                return response()->json(['message' => 'Employee not found'], 404);
            }

            $employee->restore();

            return response()->json(['message' => 'Employee restored successfully!'], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }
}