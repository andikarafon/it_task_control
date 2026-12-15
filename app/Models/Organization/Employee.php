<?php

namespace App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Project\ProjectMember;


class Employee extends Model
{
    protected $fillable = [
        'employee_code',
        'department_id',
        'team_id',
        'name',
        'email',
        'position',
        'manager_id',
        'join_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'join_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'manager_id'
        );
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(
            Employee::class,
            'manager_id'
        );
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
 * Project Membership History
 */
public function projectMemberships(): HasMany
{
    return $this->hasMany(
        ProjectMember::class,
        'employee_id'
    );
}

}
