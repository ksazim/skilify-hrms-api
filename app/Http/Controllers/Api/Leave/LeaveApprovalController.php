<?php

namespace App\Http\Controllers\Api\Leave;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\LeaveApproval;

use Illuminate\Support\Facades\DB;
use App\Models\LeaveRequest;
use App\Models\LeaveApprovalHierarchy;
use App\Models\LeaveBalance;

class LeaveApprovalController extends Controller
{
    public function list(Request $request)
    {
        try {
            // step 1: get all leave approval heirarchy for the company (id), policy (id) model name "LeaveApprovalHierarchy"
            // step 2: track if the last mandatory one approved from the approval list. 
            // step 3: if step 2, then update leave balance - reduce the number of days requested by employee, model name: LeaveBalance
            $page = $request->input('page',1);
            $limit = $request->input('limit',10);

            $query = LeaveApproval::where('company_id',$request->input('company_id'));

            if($request->has('approver_id')) $query->where('approver_id',$request->approver_id);
            if($request->has('status')) $query->where('status',$request->status);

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

        } catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function single($id)
    {
        try{
            $approval = LeaveApproval::find($id);
            if(!$approval) return response()->json(['message'=>'Leave Approval not found'],404);

            return response()->json($approval,200);

        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $leave = LeaveRequest::find($id);
        $this->calculateHierchyStatus($leave);
        $validate = Validator::make($request->all(),[
            'status'=>'required|in:approved,rejected',
            'comment'=>'nullable|string'
        ]);

        if($validate->fails()) {
            return response()->json([
                'message'=>'Validation failed',
                'errors'=>$validate->errors()
            ],422);
        }

        try{
            DB::beginTransaction();

            $user = auth()->user();

            $leave = LeaveRequest::find($id);

            // ✅ Create NEW approval entry (not update!)
            $approval = LeaveApproval::create([
                'company_id' => $leave->company_id,
                'leave_request_id' => $id,
                'approver_id' => $user->id,
                'status' => $request->status,
                'comment' => $request->comment,
                'approved_at' => now()
            ]);

            if (!$leave) {
                DB::rollBack();
                return response()->json(['message'=>'Leave Request not found'],404);
            }

            // ❌ If rejected → instantly reject whole leave
            if ($request->status === 'rejected') {

                $leave->update(['status' => 'rejected']);

                DB::commit();

                return response()->json([
                    'message'=>'Leave rejected'
                ],200);
            }

             

            // Get Hierchy 
            // Check if the last one is done 
            // If the last one is done then status "approved" otherwise keep "pending"

            // ✅ Prevent double approval
            if ($leave->status === 'approved') {
                DB::commit();
                return response()->json([
                    'message'=>'Already approved'
                ],200);
            }

            // ✅ Step 1: Get hierarchy
            $hierarchies = LeaveApprovalHierarchy::where([
                'company_id' => $leave->company_id,
                'leave_policy_id' => $leave->leave_policy_id
            ])->orderBy('level')->get();

            // ✅ Step 2: Check approvals per level
            $allApproved = true;

            foreach ($hierarchies as $hierarchy) {

                if (!$hierarchy->is_mandatory) continue;

                $approvedExists = LeaveApproval::where([
                    'leave_request_id' => $leave->id,
                    'level' => $hierarchy->level,
                    'status' => 'approved'
                ])->exists();

                if (!$approvedExists) {
                    $allApproved = false;
                    break;
                }
            }

            // ❌ Not final yet
            if (!$allApproved) {
                DB::commit();

                return response()->json([
                    'message'=>'Approval recorded. Waiting for next level.'
                ],200);
            }

            // ✅ FINAL APPROVAL

            $leave->update([
                'status' => 'approved'
            ]);

            // ✅ Deduct balance
            $year = date('Y', strtotime($leave->start_date));

            $balance = LeaveBalance::where([
                'employee_id' => $leave->employee_id,
                'leave_policy_id' => $leave->leave_policy_id,
                'year' => $year
            ])->lockForUpdate()->first();

            if (!$balance) {
                DB::rollBack();
                return response()->json([
                    'message'=>'Leave balance not found'
                ],404);
            }

            if ($balance->remaining < $leave->total_days) {
                DB::rollBack();
                return response()->json([
                    'message'=>'Insufficient balance'
                ],400);
            }

            $balance->update([
                'used' => $balance->used + $leave->total_days,
                'remaining' => $balance->remaining - $leave->total_days
            ]);

            DB::commit();

            return response()->json([
                'message'=>'Leave fully approved & balance deducted'
            ],200);

        } catch(\Exception $e){
            DB::rollBack();

            return response()->json([
                'message'=>'Internal Server Error: '.$e->getMessage()
            ],500);
        }
    }

    private function calculateHierchyStatus($leave) 
    {
        // Initiate
        // Pending
        // Completed

        return response()->json($leave);
    }
}
