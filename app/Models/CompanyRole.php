<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyRole extends Model
{
    protected $fillable = [
        'name',
        'type',
        'company_id',
        'abbreviation',
        'department_id',
        'abbreviation',
        'details',
        'hierarchy',
        'status'
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
