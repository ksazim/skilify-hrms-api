<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use App\Models\CompanyWeekend;

class WeekendController extends Controller
{
    public function list(Request $request)
    {
        try {
            $query = CompanyWeekend::query();

            if ($request->has('company_id')) {
                $query->where('company_id', $request->company_id);
            }

            return response()->json([
                'list' => $query->get()
            ], 200);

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
            'day_of_week' => 'required|integer|min:0|max:6'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $item = CompanyWeekend::create($request->all());

            return response()->json([
                'message' => 'Weekend added successfully!',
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
            $item = CompanyWeekend::find($id);

            if (!$item) {
                return response()->json(['message' => 'Weekend not found'], 404);
            }

            $item->delete();

            return response()->json([
                'message' => 'Weekend removed successfully!'
            ], 200);

        } catch(\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
