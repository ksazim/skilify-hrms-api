<?php

namespace App\Http\Controllers\Api\Leave;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\LeaveBalance;

class LeaveBalanceController extends Controller
{
    public function list(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = LeaveBalance::where('company_id', $request->input('company_id'));

            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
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
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()], 500);
        }
    }

    public function single($id)
    {
        try {
            $balance = LeaveBalance::find($id);
            if (!$balance) return response()->json(['message'=>'Leave Balance not found'], 404);
            return response()->json($balance, 200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'company_id'=>'required|exists:companies,id',
            'user_id'=>'required|exists:users,id',
            'leave_policy_id'=>'required|exists:leave_policies,id',
            'year'=>'required|digits:4',
            'total_allocated'=>'required|integer|min:0'
        ]);

        if ($validate->fails()) return response()->json(['message'=>'Validation failed','errors'=>$validate->errors()],422);

        try {
            $balance = LeaveBalance::create($request->all());
            $balance->remaining = $balance->total_allocated - ($balance->used ?? 0);
            $balance->save();

            return response()->json(['message'=>'Leave Balance created successfully','data'=>$balance],200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), [
            'company_id'=>'required|exists:companies,id',
            'user_id'=>'required|exists:users,id',
            'leave_policy_id'=>'required|exists:leave_policies,id',
            'year'=>'required|digits:4',
            'total_allocated'=>'required|integer|min:0'
        ]);

        if ($validate->fails()) return response()->json(['message'=>'Validation failed','errors'=>$validate->errors()],422);

        try {
            $balance = LeaveBalance::find($id);
            if (!$balance) return response()->json(['message'=>'Leave Balance not found'],404);

            $balance->update($request->all());
            $balance->remaining = $balance->total_allocated - ($balance->used ?? 0);
            $balance->save();

            return response()->json(['message'=>'Leave Balance updated successfully','data'=>$balance],200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function destroy($id)
    {
        try {
            $balance = LeaveBalance::find($id);
            if (!$balance) return response()->json(['message'=>'Leave Balance not found'],404);

            $balance->delete();
            return response()->json(['message'=>'Leave Balance deleted successfully'],200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }
}
