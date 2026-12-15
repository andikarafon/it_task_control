<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            // Project Identity
            $table->string('project_code', 30)->unique();
            $table->string('name', 150);

            // Project Information
            $table->text('description')->nullable();
            $table->text('objectives')->nullable();
            $table->text('scope')->nullable();

            // Project Manager
            $table->foreignId('project_manager_id')
                ->constrained('employees')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Project Schedule
            $table->date('start_date');
            $table->date('end_date');
            $table->date('actual_end_date')->nullable();

            // Project Classification
            $table->string('priority', 20)->default('medium');
            $table->string('status', 30)->default('draft');

            // Project Creator
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Indexes
            $table->index('project_manager_id');
            $table->index('status');
            $table->index('priority');
            $table->index('start_date');
            $table->index('end_date');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
