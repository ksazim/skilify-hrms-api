<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeavePolicy extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'type',
        'days_per_year',
        'approval_hierarchy_level',
        'carry_forward_limit',
        'is_paid',
        'gender_specific',
        'requires_approval'
    ];

    public function balances()
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function hierchy()
    {
        return $this->hasMany(LeaveApprovalHierarchy::class)->orderBy('level', 'DESC');
    }
}
