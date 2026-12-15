<?php

namespace App\Models\Project;

use App\Models\Organization\Department;
use App\Models\Organization\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectFunction extends Model
{
    protected $fillable = [
        'project_id',
        'department_id',
        'function_lead_id',
    ];

    /**
     * Related Project
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(
            Project::class,
            'project_id'
        );
    }

    /**
     * Related Department
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(
            Department::class,
            'department_id'
        );
    }

    /**
     * Function Lead
     */
    public function functionLead(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'function_lead_id'
        );
    }
}
