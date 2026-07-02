<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApprovalHierarchy extends Model
{
    protected $fillable = [
        'company_id',
        'leave_policy_id',
        'employee_id',
        'role_id',
        'level',
        'department_id'
    ];

    public function policy()
    {
        return $this->belongsTo(LeavePolicy::class);
    }

    public function companyRole()
    {
        return $this->belongsTo(CompanyRole::class, 'role_id');
    }
}
