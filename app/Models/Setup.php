<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setup extends Model
{
    protected $fillable = [
        'organization_name',
        'organization_logo',
        'favicon',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'zip_code',
        'country'
    ];
}
