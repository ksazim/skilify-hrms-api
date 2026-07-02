<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeWorkSchedule extends Model
{
    protected $fillable = [
        'employee_id',
        'shift_name',
        'start_time',
        'end_time',
        'working_days'
    ];
}
