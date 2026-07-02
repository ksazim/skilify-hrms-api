<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyShift extends Model
{
    protected $fillable = [
        'company_id',
        'name',
        'start_time',
        'end_time',
        'grace_time_late',
        'grace_time_early',
        'overtime_after',
        'is_night_shift'
    ];
}
