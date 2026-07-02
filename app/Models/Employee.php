<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'gender',
        'dob',
        'blood_group',
        'employee_id',
        'nid',
        'marital_status',
        'employment_type',
        'joining_date',
        'probation_end_date',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function jobDetail()
    {
        return $this->hasOne(CompanyEmployee::class);
    }

    public function salary()
    {
        return $this->hasOne(EmployeeSalary::class);
    }

    public function address()
    {
        return $this->hasOne(EmployeeAddress::class);
    }

    public function emergencyContacts()
    {
        return $this->hasOne(EmployeeEmergencyContact::class);
    }

    public function documents()
    {
        return $this->hasOne(EmployeeDocument::class);
    }

    public function company()
    {
        return $this->hasOne(CompanyEmployee::class);
    }

    public function leaveBalances()
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leavePolicy()
    {
        return $this->hasMany(LeavePolicyAssignment::class);
    }
}
