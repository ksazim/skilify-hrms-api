<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyHoliday extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'date',
        'is_recurring',
        'is_optional'
    ];
}
