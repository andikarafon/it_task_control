<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_audits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->string('action', 50);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();

            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['project_id', 'created_at'],
                'project_audits_project_created_index'
            );

            $table->index(
                ['project_id', 'action'],
                'project_audits_project_action_index'
            );

            $table->index(
                ['entity_type', 'entity_id'],
                'project_audits_entity_index'
            );

            $table->index(
                ['user_id', 'created_at'],
                'project_audits_user_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_audits');
    }
};