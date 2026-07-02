<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSummary extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'date',
        'check_in',
        'check_out',
        'working_minutes',
        'late_minutes',
        'early_departure_minutes',
        'overtime_minutes',
        'is_late',
        'left_early',
        'is_present'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
