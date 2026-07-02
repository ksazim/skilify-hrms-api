<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyEmployee extends Model
{
    protected $fillable = [
        'employee_id',
        'company_id',
        'branch_id',
        'department_id',
        'company_role_id',
        'reporting_manager_id',
        'work_type',
        'office_location'
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function designation()
    {
        return $this->belongsTo(CompanyRole::class, 'company_role_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
