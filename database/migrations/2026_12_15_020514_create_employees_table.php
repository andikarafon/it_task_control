<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            $table->string('employee_code', 30)->unique();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('team_id')
                ->nullable()
                ->constrained('teams')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->string('email', 150);
            $table->string('position', 100);

            $table->foreignId('manager_id')
                ->nullable()
                ->constrained('employees')
                ->restrictOnDelete();

            $table->date('join_date')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['department_id', 'is_active'],
                'employees_department_active_index'
            );

            $table->index(
                ['team_id', 'is_active'],
                'employees_team_active_index'
            );

            $table->index('manager_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
