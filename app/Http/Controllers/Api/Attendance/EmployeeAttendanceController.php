<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Carbon\Carbon;

use App\Models\AttendanceLog;
use App\Models\AttendanceSummary;

class EmployeeAttendanceController extends Controller
{
    public function clockIn(Request $request)
    {
        try {
            $employeeId = auth()->user()->employee->id;

            AttendanceLog::create([
                'employee_id' => $employeeId,
                'company_id' => $request->company_id ?? 6,
                'check_time' => now(),
                'type' => 'check_in',
                'source' => 'web',
                'employee_location' => $request->employee_location,
                'reason' => $request->reason
            ]);

            return response()->json([
                'message' => 'Clock-in successful'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function clockOut(Request $request)
    {
        try {
            $employeeId = auth()->user()->employee->id;

            AttendanceLog::create([
                'employee_id' => $employeeId,
                'company_id' => $request->company_id ?? 6,
                'check_time' => now(),
                'type' => 'check_out',
                'source' => 'web',
                'employee_location' => $request->employee_location,
                'reason' => $request->reason
            ]);

            return response()->json([
                'message' => 'Clock-out successful'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function todayStatus()
    {
        $employeeId = auth()->user()->employee->id;

        $data = AttendanceSummary::where('employee_id', $employeeId)
            ->whereDate('date', today())
            ->first();

        return response()->json($data);
    }

    public function logs(Request $request)
    {
        $employeeId = auth()->user()->employee->id;

        return AttendanceLog::where('employee_id', $employeeId)
            ->orderBy('check_time', 'desc')
            ->paginate(10);
    }
}
