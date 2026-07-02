<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryAdjustment extends Model
{
    protected $fillable = [
        'payroll_id',
        'type',
        'title',
        'amount'
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    public function isEarning()
    {
        return $this->type === 'earning';
    }

    public function isDeduction()
    {
        return $this->type === 'deduction';
    }
}
