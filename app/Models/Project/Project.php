<?php

namespace App\Models\Project;

use App\Models\Organization\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;



class Project extends Model
{
    protected $fillable = [
        'project_code',
        'name',
        'description',
        'objectives',
        'scope',
        'project_manager_id',
        'start_date',
        'end_date',
        'actual_end_date',
        'priority',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'actual_end_date' => 'date',
        ];
    }

    /**
     * Project Manager
     */
    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'project_manager_id'
        );
    }

    /**
     * Project Creator
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

 /**
 * Project Functions
 */
public function projectFunctions(): HasMany
{
    return $this->hasMany(
        ProjectFunction::class,
        'project_id'
    );
}   

/**
 * Project Members
 */
public function projectMembers(): HasMany
{
    return $this->hasMany(
        ProjectMember::class,
        'project_id'
    );
}

/**
 * Project Milestones
 */
public function milestones(): HasMany
{
    return $this->hasMany(
        Milestone::class,
        'project_id'
    );
}

/**
 * Project Audit History
 */
public function audits(): HasMany
{
    return $this->hasMany(
        ProjectAudit::class,
        'project_id'
    );
}

}
