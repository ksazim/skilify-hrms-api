<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRule extends Model
{
    protected $fillable = [
        'company_id',
        'late_grace_minutes',
        'early_leave_grace_minutes',
        'minimum_overtime_minutes',
        'count_overtime_after_shift'
    ];
}
