<?php
namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AttendanceSummary;

class AttendanceSummaryController extends Controller
{
    public function list(Request $request)
    {
        $query = AttendanceSummary::with(['employee.user', 'employee.department'])
            ->orderBy('date', 'desc')
            ->orderBy('employee_id', 'asc');

        // Filter by employee ID
        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by date range
        if ($request->from && $request->to) {
            $query->whereBetween('date', [$request->from, $request->to]);
        } elseif ($request->from) {
            $query->whereDate('date', '>=', $request->from);
        } elseif ($request->to) {
            $query->whereDate('date', '<=', $request->to);
        }

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by company (via employee -> user -> company_id)
        if ($request->company_id) {
            $query->whereHas('employee.user', function ($q) use ($request) {
                $q->where('company_id', $request->company_id);
            });
        }

        // Filter by department (via employee -> department)
        if ($request->department) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('department', $request->department);
            });
        }

        return response()->json(
            $query->paginate($request->per_page ?? 25)
        );
    }
}