<?php

namespace App\Models\Organization;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Department extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function parentDepartment(): BelongsTo
    {
        return $this->belongsTo(
            Department::class,
            'parent_department_id'
        );
    }

    public function childDepartments(): HasMany
    {
        return $this->hasMany(
            Department::class,
            'parent_department_id'
        );
    }
}
