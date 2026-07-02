<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'name',
        'company_id',
        'branch_id',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'latitude',
        'longitude',
        'status'
    ];

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    /** Departments under this company */
    public function roles()
    {
        return $this->hasMany(CompanyRole::class);
    }
}
