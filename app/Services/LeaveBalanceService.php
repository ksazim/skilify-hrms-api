<?php 
namespace App\Services;

use App\Models\LeavePolicy;
use App\Models\LeaveBalance;

use App\Http\Controllers\Api\Leave\DB;

class LeaveBalanceService
{
    public static function assignPolicyToEmployee($employeeId, $policyId, $companyId)
    {
        $year = now()->year;

        $policy = LeavePolicy::find($policyId);

        if (!$policy) return;

        // Get existing balance (if any)
        $balance = LeaveBalance::where([
            'employee_id' => $employeeId,
            'leave_policy_id' => $policyId,
            'year' => $year
        ])->first();

        $carriedForward = 0;

        // Optional: get last year carry forward
        $lastYearBalance = LeaveBalance::where([
            'employee_id' => $employeeId,
            'leave_policy_id' => $policyId,
            'year' => $year - 1
        ])->first();

        if ($lastYearBalance) {
            $carriedForward = min(
                $lastYearBalance->remaining,
                $policy->carry_forward_limit
            );
        }

        $totalAllocated = $policy->days_per_year + $carriedForward;

        if ($balance) {
            // ✅ Update existing
            $balance->update([
                'total_allocated' => $totalAllocated,
                'remaining' => $totalAllocated - $balance->used,
                'carried_forward' => $carriedForward
            ]);
        } else {
            // ✅ Create new
            LeaveBalance::create([
                'company_id' => $companyId,
                'employee_id' => $employeeId,
                'leave_policy_id' => $policyId,
                'year' => $year,
                'total_allocated' => $totalAllocated,
                'used' => 0,
                'remaining' => $totalAllocated,
                'carried_forward' => $carriedForward
            ]);
        }
    }

    public static function removePolicyFromEmployee($employeeId, $policyId)
    {
        $year = now()->year;

        LeaveBalance::where([
            'employee_id' => $employeeId,
            'leave_policy_id' => $policyId,
            'year' => $year
        ])->delete();
    }
}