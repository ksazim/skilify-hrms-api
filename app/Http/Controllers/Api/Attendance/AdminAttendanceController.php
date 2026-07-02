<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Employee;
use App\Models\AttendanceSummary;

class AdminAttendanceController extends Controller
{
    public function todayEmployees(Request $request)
    {
        $companyId = $request->company_id;

        $employees = Employee::with(['user','company'])
            ->whereHas('company', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->get();

        $data = $employees->map(function ($emp) {
            $attendance = AttendanceSummary::where('employee_id', $emp->id)
                ->whereDate('date', today())
                ->first();

            return [
                'employee' => $emp,
                'attendance' => $attendance
            ];
        });

        return response()->json($data);
    }

    public function updateAttendance(Request $request)
    {
        $summary = AttendanceSummary::find($request->id);

        if (!$summary) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $summary->update($request->all());

        return response()->json([
            'message' => 'Attendance updated'
        ]);
    }
}
