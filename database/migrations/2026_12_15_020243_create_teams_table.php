<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();

            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->string('code', 30)->unique();
            $table->string('name', 100);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['department_id', 'is_active'],
                'teams_department_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
