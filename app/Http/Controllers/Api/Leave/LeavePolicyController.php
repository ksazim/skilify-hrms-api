<?php

namespace App\Http\Controllers\Api\Leave;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\LeavePolicy;

class LeavePolicyController extends Controller
{
    public function list(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = LeavePolicy::where('company_id', $request->input('company_id'));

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

    public function listByCompany(Request $request, $company_id)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = LeavePolicy::where('company_id', $company_id);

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
        try {
            $policy = LeavePolicy::find($id);
            if (!$policy) {
                return response()->json(['message' => 'Leave Policy not found'], 404);
            }
            return response()->json($policy, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Internal Server Error: '.$e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'name' => 'required|string',
            'company_id' => 'required|exists:companies,id',
            'type' => 'required|string',
            'days_per_year' => 'required|integer',
            'status' => 'required|in:active,inactive'
        ]);

        if ($validate->fails()) {
            return response()->json(['message'=>'Validation failed', 'errors'=>$validate->errors()], 422);
        }

        try {
            $policy = LeavePolicy::create($request->all());
            return response()->json(['message'=>'Leave Policy created successfully', 'data'=>$policy], 200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), [
            'name' => 'required|string',
            'company_id' => 'required|exists:companies,id',
            'type' => 'required|string',
            'days_per_year' => 'required|integer',
            'status' => 'required|in:active,inactive'
        ]);

        if ($validate->fails()) {
            return response()->json(['message'=>'Validation failed', 'errors'=>$validate->errors()], 422);
        }

        try {
            $policy = LeavePolicy::find($id);
            if (!$policy) return response()->json(['message'=>'Leave Policy not found'], 404);

            $policy->update($request->all());
            return response()->json(['message'=>'Leave Policy updated successfully', 'data'=>$policy], 200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $policy = LeavePolicy::find($id);
            if (!$policy) return response()->json(['message'=>'Leave Policy not found'], 404);

            $policy->delete();
            return response()->json(['message'=>'Leave Policy deleted successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['message'=>'Internal Server Error: '.$e->getMessage()], 500);
        }
    }
}
