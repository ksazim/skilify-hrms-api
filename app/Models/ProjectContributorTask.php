<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectContributorTask extends Model
{
    protected $fillable = [
        'company_id',
        'project_id',
        'contributor_id',
        'assigned_task',
        'deadline'
    ];
}
