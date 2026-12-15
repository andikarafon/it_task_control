<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_members', function (Blueprint $table) {
            $table->id();

            // Project Reference
            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Employee Reference
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Department Snapshot
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Membership Role
            $table->string('member_role', 30);

            // Membership Period
            $table->date('joined_at');
            $table->date('left_at')->nullable();

            // Generated Column:
            // Active membership = employee_id
            // Inactive membership = NULL
            $table->unsignedBigInteger('active_employee_id')
                ->nullable()
                ->storedAs(
                    'CASE WHEN left_at IS NULL THEN employee_id ELSE NULL END'
                );

            // Prevent multiple active memberships
            // for the same employee in one project.
            $table->unique(
                ['project_id', 'active_employee_id'],
                'project_members_active_unique'
            );

            // Additional indexes
            $table->index('employee_id');
            $table->index('department_id');
            $table->index('member_role');
            $table->index('joined_at');
            $table->index('left_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
    }
};
