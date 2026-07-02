<?php

namespace App\Http\Controllers\Api\Leave;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\LeaveApprovalHierarchy;
use App\Models\LeavePolicy;

class LeaveApprovalHierarchyController extends Controller
{
    public function list(Request $request)
    {
        try{
            $page = $request->input('page',1);
            $limit = $request->input('limit',10);

            $query = LeaveApprovalHierarchy::where('company_id',$request->input('company_id'));

            if($request->has('role_id')) $query->where('role_id',$request->role_id);
            if($request->has('user_id')) $query->where('user_id',$request->user_id);

            $sortBy = $request->input('sort_by','level');
            $sortOrder = $request->input('sort_order','asc');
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

    public function listBySpecifications(Request $request, $company_id, $policy_id)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = LeaveApprovalHierarchy::where('company_id', $company_id)->where('leave_policy_id', $policy_id);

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
            $hierarchy = LeaveApprovalHierarchy::find($id);
            if(!$hierarchy) return response()->json(['message'=>'Hierarchy not found'],404);

            return response()->json($hierarchy,200);

        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(),[
            'company_id'=>'required|exists:companies,id',
            'level'=>'required|integer|min:1',
            'role_id'=>'nullable|exists:company_roles,id',
            'employee_id'=>'nullable|exists:employees,id',
            'leave_policy_id'=>'nullable|exists:leave_policies,id',
            'mandatory'=>'boolean'
        ]);

        if($validate->fails()) return response()->json(['message'=>'Validation failed','errors'=>$validate->errors()],422);

        try{
            $hierarchy = LeaveApprovalHierarchy::create($request->all());

            $policy = LeavePolicy::find($request->leave_policy_id);

            $policy->increment('approval_hierarchy_level');
            
            return response()->json(['message'=>'Hierarchy created successfully','data'=>$hierarchy],200);
        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function update(Request $request,$id)
    {
        $validate = Validator::make($request->all(),[
            'level'=>'required|integer|min:1',
            'role_id'=>'nullable|exists:company_roles,id',
            'user_id'=>'nullable|exists:users,id',
            'leave_policy_id'=>'nullable|exists:leave_policies,id',
            'mandatory'=>'boolean'
        ]);

        if($validate->fails()) return response()->json(['message'=>'Validation failed','errors'=>$validate->errors()],422);

        try{
            $hierarchy = LeaveApprovalHierarchy::find($id);
            if(!$hierarchy) return response()->json(['message'=>'Hierarchy not found'],404);

            $hierarchy->update($request->all());
            return response()->json(['message'=>'Hierarchy updated successfully','data'=>$hierarchy],200);

        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }

    public function destroy($id)
    {
        try{
            $hierarchy = LeaveApprovalHierarchy::find($id);
            if(!$hierarchy) return response()->json(['message'=>'Hierarchy not found'],404);

            $hierarchy->delete();
            return response()->json(['message'=>'Hierarchy deleted successfully'],200);

        }catch(\Exception $e){
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()],500);
        }
    }
}
