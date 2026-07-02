<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyWeekend extends Model
{
    protected $fillable = [
        'company_id',
        'day_of_week'
    ];
}
