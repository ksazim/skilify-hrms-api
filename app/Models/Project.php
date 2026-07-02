<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [

        'company_id',
        'manager_id',
        'name',
        'description',
        'category',
        'priority',
        'start_date',
        'end_date',
        'budget',
        'progress',
        'thumbnail',
        'status'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'budget' => 'decimal:2'
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function manager()
    {
        return $this->belongsTo(
            Employee::class,
            'manager_id'
        );
    }

    public function tasks()
    {
        return $this->belongsTo(
            ProjectTask::class,
            'project_id'
        );
    }

    public function employees()
    {
        return $this->belongsTo(
            ProjectContributor::class,
            'project_id'
        );
    }
}
