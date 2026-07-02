<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectTask extends Model
{
    protected $fillable = [
        'company_id',
        'project_id',
        'task',
        'status'
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function employee()
    {
        return $this->hasOne(ProjectContributorTask::class, 'contributor_id');
    }
}
