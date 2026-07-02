<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'details',
        'hierarchy',
        'status'
    ];

    public function roles()
    {
        return $this->hasMany(CompanyRole::class);
    }
}
