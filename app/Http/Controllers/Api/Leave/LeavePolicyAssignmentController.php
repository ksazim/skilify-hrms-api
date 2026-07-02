<?php

namespace App\Http\Controllers\Api\Leave;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\LeavePolicyAssignment;
use App\Models\Employee;

use App\Services\LeaveBalanceService;

use DB;

class LeavePolicyAssignmentController extends Controller
{
    public function list(Request $request)
    {
        try{
            $page = $request->input('page',1);
            $limit = $request->input('limit',10);

            $query = LeavePolicyAssignment::where('company_id',$request->input('company_id'));

            if($request->has('user_id')) $query->where('user_id',$request->user_id);
            if($request->has('role_id')) $query->where('role_id',$request->role_id);

            $sortBy = $request->input('sort_by','created_at');
            $sortOrder = $request->input('sort_order','desc');
            $query->orderBy($sortBy,$sortOrder);

            $paginated = $query->paginate($limit,['*'],'page',$page);

            return response()->json([
                'list'=>$paginated->items(),
                'pagination'=>[
                    'current_page'=>$paginated->currentPage(),
                    'total_pages'=>$paginated->lastPage(),
                    'total'=>$paginated->total(),
                    'per_page'=>$paginated->perPage()
                ]
            ],200);

        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function listBySpecifications(Request $request, $company_id, $employee_id)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = LeavePolicyAssignment::with('policy')->where('company_id', $company_id)->where('employee_id', $employee_id);

            if ($request->has('search')) {
                $query->where('name', 'like', '%' . $request->search . '%');
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $paginated = $query->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'list' => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'total_pages' => $paginated->lastPage(),
                    'total' => $paginated->total(),
                    'per_page' => $paginated->perPage()
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Internal Server Error: '.$e->getMessage()], 500);
        }
    }

    public function single($id)
    {
        try{
            $assignment = LeavePolicyAssignment::find($id);
            if(!$assignment) return response()->json(['message'=>'Assignment not found'],404);

            return response()->json($assignment,200);

        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(),[
            'company_id'=>'required|exists:companies,id',
            'leave_policy_id'=>'required|exists:leave_policies,id',
            'employee_id'=>'nullable|exists:employees,id',
            'role_id'=>'nullable|exists:roles,id',
            'department_id'=>'nullable|exists:departments,id',
        ]);

        if($validate->fails()) {
            return response()->json([
                'message'=>'Validation failed',
                'errors'=>$validate->errors()
            ],422);
        }

        try{
            DB::beginTransaction();

            $assignment = LeavePolicyAssignment::create($request->all());

            // ✅ Get employees based on assignment type
            $employees = collect();

            if ($request->employee_id) {
                $employees = Employee::where('id', $request->employee_id)->get();
            } elseif ($request->role_id) {
                $employees = Employee::whereHas('roles', function($q) use ($request){
                    $q->where('id', $request->role_id);
                })->get();
            } elseif ($request->department_id) {
                $employees = Employee::where('department_id', $request->department_id)->get();
            }

            // ✅ Update balances
            foreach ($employees as $employee) {
                LeaveBalanceService::assignPolicyToEmployee(
                    $employee->id,
                    $request->leave_policy_id,
                    $request->company_id
                );
            }

            DB::commit();

            return response()->json([
                'message'=>'Assignment created successfully',
                'data'=>$assignment
            ],200);

        }catch(\Exception $e){
            DB::rollBack();
            return response()->json([
                'message'=>'Internal Server Error: '.$e->getMessage()
            ],500);
        }
    }

    public function update(Request $request,$id)
    {
        $validate = Validator::make($request->all(),[
            'company_id'=>'required|exists:companies,id',
            'leave_policy_id'=>'required|exists:leave_policies,id',
            'employee_id'=>'nullable|exists:employees,id',
            'role_id'=>'nullable|exists:roles,id',
            'department_id'=>'nullable|exists:departments,id',
        ]);

        if($validate->fails()) {
            return response()->json([
                'message'=>'Validation failed',
                'errors'=>$validate->errors()
            ],422);
        }

        try{
            DB::beginTransaction();

            $assignment = LeavePolicyAssignment::find($id);
            if(!$assignment) {
                return response()->json(['message'=>'Assignment not found'],404);
            }

            $assignment->update($request->all());

            // Recalculate balances (same logic as store)
            $employees = collect();

            if ($request->employee_id) {
                $employees = Employee::where('id', $request->employee_id)->get();
            } elseif ($request->role_id) {
                $employees = Employee::whereHas('roles', function($q) use ($request){
                    $q->where('id', $request->role_id);
                })->get();
            } elseif ($request->department_id) {
                $employees = Employee::where('department_id', $request->department_id)->get();
            }

            foreach ($employees as $employee) {
                LeaveBalanceService::assignPolicyToEmployee(
                    $employee->id,
                    $request->leave_policy_id,
                    $request->company_id
                );
            }

            DB::commit();

            return response()->json([
                'message'=>'Assignment updated successfully',
                'data'=>$assignment
            ],200);

        }catch(\Exception $e){
            DB::rollBack();
            return response()->json([
                'message'=>'Internal Server Error: '.$e->getMessage()
            ],500);
        }
    }

    public function destroy($id)
    {
        try{
            DB::beginTransaction();

            $assignment = LeavePolicyAssignment::find($id);

            if(!$assignment) {
                return response()->json(['message'=>'Assignment not found'],404);
            }

            // Find affected employees
            $employees = collect();

            if ($assignment->employee_id) {
                $employees = Employee::where('id', $assignment->employee_id)->get();
            } elseif ($assignment->role_id) {
                $employees = Employee::whereHas('roles', function($q) use ($assignment){
                    $q->where('id', $assignment->role_id);
                })->get();
            } elseif ($assignment->department_id) {
                $employees = Employee::where('department_id', $assignment->department_id)->get();
            }

            foreach ($employees as $employee) {
                LeaveBalanceService::removePolicyFromEmployee(
                    $employee->id,
                    $assignment->leave_policy_id
                );
            }

            $assignment->delete();

            DB::commit();

            return response()->json([
                'message'=>'Assignment deleted successfully'
            ],200);

        }catch(\Exception $e){
            DB::rollBack();
            return response()->json([
                'message'=>'Internal Server Error: '.$e->getMessage()
            ],500);
        }
    }
}
