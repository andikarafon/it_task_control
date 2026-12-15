<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();

            // Project Reference
            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            // Milestone Information
            $table->string('name', 150);
            $table->text('description')->nullable();

            // Milestone Weight
            $table->decimal('weight', 5, 2);

            // Milestone Schedule
            $table->date('start_date');
            $table->date('due_date');

            // Milestone Status
            $table->string('status', 30)->default('planned');

            // Completion Information
            $table->dateTime('completed_at')->nullable();

            // Indexes
            $table->index('project_id');
            $table->index('status');
            $table->index('due_date');

            $table->timestamps();
        });

        // MySQL 8.4.3 CHECK Constraints

        DB::statement("
            ALTER TABLE milestones
            ADD CONSTRAINT milestones_weight_range_check
            CHECK (weight > 0 AND weight <= 100)
        ");

        DB::statement("
            ALTER TABLE milestones
            ADD CONSTRAINT milestones_date_range_check
            CHECK (start_date <= due_date)
        ");

        DB::statement("
            ALTER TABLE milestones
            ADD CONSTRAINT milestones_status_check
            CHECK (
                status IN (
                    'planned',
                    'in_progress',
                    'completed',
                    'cancelled'
                )
            )
        ");

        DB::statement("
            ALTER TABLE milestones
            ADD CONSTRAINT milestones_completed_at_check
            CHECK (
                status <> 'completed'
                OR completed_at IS NOT NULL
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('milestones');
    }
};
