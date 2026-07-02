<?php

namespace App\Http\Controllers\Api\Leave;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

use App\Models\LeaveRequest;
use App\Models\LeaveApprovalHierarchy;
use App\Models\LeaveApproval;
use App\Models\Employee;

use App\Http\Resources\Leave\LeaveRequestResource;

class LeaveRequestController extends Controller
{
    public function list(Request $request)
    {
        try {
            // Team lead can see only his team members requests
            // HR can see all employee in his designated company 

            $user = auth()->user();

            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = LeaveRequest::with('policy');

            // Role-based filtering
            if (!$user->hasRole(['admin','Super Administrator']) && $user->employee?->company?->designation?->type !== 'admin') {   
                $query->where('employee_id', $user->employee?->id)
                ->where('company_id', $user->employee?->company?->id);
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('date')) {
                $query->whereDate('created_at', $request->date);
            }

            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            $paginated = $query->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'list' => LeaveRequestResource::collection($paginated->items()),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'total_pages' => $paginated->lastPage(),
                    'total' => $paginated->total(),
                    'per_page' => $paginated->perPage()
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function single($id)
    {
        try {
            $user = auth()->user();

            $leave = LeaveRequest::find($id);

            if (!$leave) {
                return response()->json([
                    'message' => 'Leave Request not found'
                ], 404);
            }
            
            if ($user->hasRole(['admin', 'Super Administrator'])) {
                return response()->json($leave, 200);
            }
            
            if ($leave->employee_id !== $user->employee->id) {
                return response()->json([
                    'message' => 'Unauthorized'
                ], 403);
            }

            return response()->json($leave, 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'leave_policy_id' => 'required|exists:leave_policies,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason' => 'nullable|string'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $user = auth()->user();

            DB::beginTransaction();

            $employee = Employee::where('user_id', $user->id)->first();

            if (!$employee) {
                return response()->json(['message' => 'Employee not found'], 404);
            }


            $filePath = '';

            if ($request->hasFile('file')) {
                $filePath = uploadFile($request->file('file'), 'leave');
            }

            $leave = LeaveRequest::create([
                'company_id' => $employee->company->id,
                'employee_id' => $employee->id,
                'leave_policy_id' => $request->leave_policy_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'total_days' => $request->total_days,
                'reason' => $request->reason,
                'attachment' => $filePath,
                'approval_hierarchy' => 0,
                'status' => 'pending'
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Leave Request created successfully',
                'data' => $leave
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_days' => 'required|numeric|min:0.5',
            'reason' => 'nullable|string',
            'status' => 'nullable|in:pending,approved,rejected,cancelled'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $user = auth()->user();
            $employee = Employee::where('user_id', $user->id)->first();

            $leave = LeaveRequest::find($id);

            if (!$leave) {
                return response()->json(['message' => 'Leave Request not found'], 404);
            }

            // ✅ Admin access
            if ($user->hasRole(['admin', 'Super Admin'])) {
                $authorized = true;
            } else {
                // ✅ Employee → only own leave
                if (!$employee || $leave->employee_id !== $employee->id) {
                    return response()->json(['message' => 'Unauthorized'], 403);
                }
            }

            $filePath = $leave->attachment;

            if ($request->hasFile('file')) {
                $filePath = uploadFile($request->file('file'), 'leave');
            }

            $leave->increment('approval_hierarchy');

            // ✅ Employee cannot change status
            $status = $leave->status;
            if ($user->hasRole(['admin', 'Super Admin']) && $request->status) {
                if($leave->approval_hierarchy < $leave->policy?->approval_hierchy_level) {
                    $status = $request->status;
                }

                if($leave->approval_hierarchy == $leave->policy?->approval_hierchy_level) {
                    $status = 'approved';
                }
            }

            $leave->update([
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'total_days' => $request->total_days,
                'reason' => $request->reason,
                'attachment' => $filePath,
                'status' => $status
            ]);

            return response()->json([
                'message' => 'Leave Request updated successfully',
                'data' => $leave
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = auth()->user();
            $employee = Employee::where('user_id', $user->id)->first();

            $leave = LeaveRequest::find($id);

            if (!$leave) {
                return response()->json(['message' => 'Leave Request not found'], 404);
            }

            if ($user->hasRole(['admin', 'Super Admin'])) {
                $leave->delete();

                return response()->json([
                    'message' => 'Leave Request deleted successfully'
                ], 200);
            }

            if (!$employee || $leave->employee_id !== $employee->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            if ($leave->status === 'approved') {
                return response()->json([
                    'message' => 'Approved leave cannot be cancelled'
                ], 400);
            }

            $leave->update([
                'status' => 'cancelled'
            ]);

            return response()->json([
                'message' => 'Leave Request cancelled successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }
}