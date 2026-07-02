<?php

namespace App\Http\Controllers\Api\Payroll;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Carbon\Carbon;
use App\Models\Payroll;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\EmployeeSalary;
use App\Models\LeaveRequest;
use App\Models\AttendanceSummary;

class PayrollController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Payroll List
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $payrolls = Payroll::with([
            'employee.user'
        ])
        ->latest()
        ->paginate(20);

        return response()->json([
            'status' => true,
            'data' => $payrolls
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Single Payroll
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        $payroll = Payroll::with([
            'employee.user',
            'items'
        ])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $payroll
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Monthly Payroll
    |--------------------------------------------------------------------------
    */

    public function generate(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer'
        ]);

        $month = $request->month;
        $year = $request->year;

        $employees = Employee::with([
            'salary'
        ])->where('status', 'active')->get();

        $generatedPayrolls = [];

        foreach ($employees as $employee) {

            // Prevent duplicate payroll
            $exists = Payroll::where([
                'employee_id' => $employee->id,
                'month' => $month,
                'year' => $year
            ])->exists();

            if ($exists) {
                continue;
            }

            $salary = $employee->salary;

            if (!$salary) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Salary Calculation
            |--------------------------------------------------------------------------
            */

            $grossSalary =
                $salary->basic_salary +
                $salary->house_rent +
                $salary->medical_allowance +
                $salary->transport_allowance;

            /*
            |--------------------------------------------------------------------------
            | Attendance Summary
            |--------------------------------------------------------------------------
            */

            $attendanceSummaries = AttendanceSummary::where(
                'employee_id',
                $employee->id
            )
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

            $lateCount = $attendanceSummaries
                ->where('is_late', true)
                ->count();

            $overtimeMinutes = $attendanceSummaries
                ->sum('overtime_minutes');

            /*
            |--------------------------------------------------------------------------
            | Late Deduction
            |--------------------------------------------------------------------------
            */

            $lateDeduction = 0;

            if ($lateCount >= 3) {

                $dailySalary = $grossSalary / 30;

                $lateDeduction =
                    floor($lateCount / 3) *
                    ($dailySalary / 2);
            }

            /*
            |--------------------------------------------------------------------------
            | Leave Deduction
            |--------------------------------------------------------------------------
            */

            $approvedLeaves = LeaveRequest::where([
                'employee_id' => $employee->id,
                'status' => 'approved'
            ])
            ->whereMonth('start_date', $month)
            ->whereYear('start_date', $year)
            ->sum('total_days');

            /*
            |--------------------------------------------------------------------------
            | Example Leave Rule
            |--------------------------------------------------------------------------
            | First 2 leave days free
            |--------------------------------------------------------------------------
            */

            $unpaidLeaves = max(0, $approvedLeaves - 2);

            $dailySalary = $grossSalary / 30;

            $leaveDeduction =
                $dailySalary * $unpaidLeaves;

            /*
            |--------------------------------------------------------------------------
            | Overtime
            |--------------------------------------------------------------------------
            */

            $overtimeHours = $overtimeMinutes / 60;

            $hourlyRate =
                ($grossSalary / 30) / 8;

            $overtimeAmount =
                $hourlyRate *
                $overtimeHours *
                1.5;

            /*
            |--------------------------------------------------------------------------
            | Bonus
            |--------------------------------------------------------------------------
            */

            $bonusAmount = $salary->bonus ?? 0;

            /*
            |--------------------------------------------------------------------------
            | Net Salary
            |--------------------------------------------------------------------------
            */

            $netSalary =
                $grossSalary +
                $bonusAmount +
                $overtimeAmount -
                $lateDeduction -
                $leaveDeduction;

            /*
            |--------------------------------------------------------------------------
            | Create Payroll
            |--------------------------------------------------------------------------
            */

            $payroll = Payroll::create([
                'company_id' => $request->company_id,
                'employee_id' => $employee->id,

                'month' => $month,
                'year' => $year,

                'gross_salary' => $grossSalary,

                'leave_deduction' => $leaveDeduction,

                'late_deduction' => $lateDeduction,

                'overtime_amount' => $overtimeAmount,

                'bonus_amount' => $bonusAmount,

                'net_salary' => $netSalary,

                'status' => 'draft'
            ]);

            /*
            |--------------------------------------------------------------------------
            | Payroll Items
            |--------------------------------------------------------------------------
            */

            $items = [

                [
                    'type' => 'earning',
                    'title' => 'Basic Salary',
                    'amount' => $salary->basic_salary
                ],

                [
                    'type' => 'earning',
                    'title' => 'House Rent',
                    'amount' => $salary->house_rent
                ],

                [
                    'type' => 'earning',
                    'title' => 'Medical Allowance',
                    'amount' => $salary->medical_allowance
                ],

                [
                    'type' => 'earning',
                    'title' => 'Transport Allowance',
                    'amount' => $salary->transport_allowance
                ],

                [
                    'type' => 'earning',
                    'title' => 'Bonus',
                    'amount' => $bonusAmount
                ],

                [
                    'type' => 'earning',
                    'title' => 'Overtime',
                    'amount' => $overtimeAmount
                ],

                [
                    'type' => 'deduction',
                    'title' => 'Late Deduction',
                    'amount' => $lateDeduction
                ],

                [
                    'type' => 'deduction',
                    'title' => 'Leave Deduction',
                    'amount' => $leaveDeduction
                ]
            ];

            foreach ($items as $item) {

                PayrollItem::create([
                    'payroll_id' => $payroll->id,
                    'type' => $item['type'],
                    'title' => $item['title'],
                    'amount' => $item['amount']
                ]);
            }

            $generatedPayrolls[] = $payroll;
        }

        return response()->json([
            'status' => true,
            'message' => 'Payroll generated successfully',
            'data' => $generatedPayrolls
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Mark Payroll As Paid
    |--------------------------------------------------------------------------
    */

    public function markAsPaid($id)
    {
        $payroll = Payroll::findOrFail($id);

        $payroll->update([
            'status' => 'paid',
            'paid_at' => now()
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Payroll marked as paid'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Payroll
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $payroll = Payroll::findOrFail($id);

        if ($payroll->status === 'paid') {

            return response()->json([
                'status' => false,
                'message' => 'Paid payroll cannot be deleted'
            ], 422);
        }

        $payroll->delete();

        return response()->json([
            'status' => true,
            'message' => 'Payroll deleted successfully'
        ]);
    }
}
