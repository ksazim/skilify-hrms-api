<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\CompanyShift;

class ShiftController extends Controller
{
    public function list(Request $request)
    {
        try {
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);

            $query = CompanyShift::query();

            if ($request->has('search')) {
                $query->where('name', 'like', '%' . $request->search . '%');
            }

            if ($request->has('company_id')) {
                $query->where('company_id', $request->company_id);
            }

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

        } catch(\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function single($id)
    {
        try {
            $item = CompanyShift::find($id);

            if (!$item) {
                return response()->json(['message' => 'Shift not found'], 404);
            }

            return response()->json($item, 200);

        } catch(\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'company_id' => 'required',
            'name' => 'required',
            'start_time' => 'required',
            'end_time' => 'required'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $item = CompanyShift::create($request->all());

            return response()->json([
                'message' => 'Shift created successfully!',
                'data' => $item
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $item = CompanyShift::find($id);

            if (!$item) {
                return response()->json(['message' => 'Shift not found'], 404);
            }

            $item->update($request->all());

            return response()->json([
                'message' => 'Shift updated successfully!',
                'data' => $item
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $item = CompanyShift::find($id);

            if (!$item) {
                return response()->json(['message' => 'Shift not found'], 404);
            }

            $item->delete();

            return response()->json([
                'message' => 'Shift deleted successfully!'
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
