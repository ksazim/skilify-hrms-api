<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectContributor extends Model
{
    protected $fillable = [
        'company_id',
        'project_id',
        'employee_id',
        'role',
        'status',
        'progress',
        'note',
        'started_at',
        'completed_at'
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
