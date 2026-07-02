<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'check_time',
        'type',
        'reason',
        'employee_location',
        'source'
    ];

    protected $casts = [
        'check_time' => 'datetime',
    ];
}
