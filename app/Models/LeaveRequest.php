<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    protected $fillable = [
        'company_id',
        'employee_id',
        'leave_policy_id',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'comment',
        'attachment',
        'approval_hierarchy',
        'status',
        'applied_at'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function policy()
    {
        return $this->belongsTo(LeavePolicy::class, 'leave_policy_id');
    }

    public function approvals()
    {
        return $this->hasMany(LeaveApproval::class);
    }
}
