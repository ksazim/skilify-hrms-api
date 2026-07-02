<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\AttendanceLog;

class AttendanceLogController extends Controller
{
    public function list(Request $request)
    {
        $query = AttendanceLog::query();

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        return response()->json(
            $query->orderBy('check_time', 'desc')->paginate(20)
        );
    }
}
