<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeavePolicyAssignment extends Model
{
    protected $fillable = [
        'company_id',
        'leave_policy_id',
        'employee_id',
        'role_id',
        'department_id'
    ];

    public function policy()
    {
        return $this->belongsTo(LeavePolicy::class, 'leave_policy_id');
    }
}
