<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\AttendanceLog;
use App\Models\AttendanceSummary;
use Carbon\Carbon;

class AttendanceProcess extends Command
{
    protected $signature = 'attendance:process';
    protected $description = 'Process attendance logs into summaries'; 

    public function handle()
    {
        $date = today();

        $logs = AttendanceLog::whereDate('check_time', $date)
            ->orderBy('check_time')
            ->get()
            ->groupBy('employee_id');

        foreach ($logs as $employeeId => $employeeLogs) {

            $checkIn = $employeeLogs->where('type', 'check_in')->first();
            $checkOut = $employeeLogs->where('type', 'check_out')->last();

            $workedMinutes = null;

            if ($checkIn && $checkOut) {
                $workedMinutes = Carbon::parse($checkIn->check_time)
                    ->diffInMinutes(Carbon::parse($checkOut->check_time));
            }

            $companyId = $checkIn?->company_id ?? $checkOut?->company_id;

            AttendanceSummary::updateOrCreate(
            [
                'employee_id' => $employeeId,
                'company_id' => $companyId,
                'date' => $date,
            ],
            [
                'check_in' => $checkIn?->check_time,
                'check_out' => $checkOut?->check_time,
                'worked_minutes' => $workedMinutes,
                'status' => $this->getStatus($checkIn, $checkOut, $workedMinutes),
            ]
            );
        }

        $this->info('Attendance processed successfully.');
    }

    private function getStatus($checkIn, $checkOut, $workedMinutes = null): string
    {
        // ❌ No check-in → Absent
        if (!$checkIn) {
            return 'absent';
        }

        // ⚠️ Check-in but no check-out → Incomplete
        if ($checkIn && !$checkOut) {
            return 'incomplete';
        }

        // ⏰ Late logic (example: after 9:15 AM)
        $lateThreshold = Carbon::parse($checkIn->check_time->format('Y-m-d') . ' 09:15:00');

        if ($checkIn->check_time->gt($lateThreshold)) {
            return 'late';
        }

        // ⏳ Half-day logic (example: less than 4 hours)
        if ($workedMinutes !== null && $workedMinutes < 240) {
            return 'half_day';
        }

        // ✅ Otherwise present
        return 'present';
    }
}
