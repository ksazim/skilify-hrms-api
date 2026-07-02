<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'leave_policy_id',
        'year',
        'total_allocated',
        'used',
        'remaining',
        'carried_forward'
    ];
}
