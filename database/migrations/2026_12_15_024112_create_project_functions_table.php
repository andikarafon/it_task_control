<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_functions', function (Blueprint $table) {
            $table->id();

            // Project Reference
            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Department Reference
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Function Lead Reference
            $table->foreignId('function_lead_id')
                ->constrained('employees')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Unique Constraint
            $table->unique(
                ['project_id', 'department_id'],
                'project_functions_project_department_unique'
            );

            // Additional Index
            $table->index('function_lead_id');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_functions');
    }
};
