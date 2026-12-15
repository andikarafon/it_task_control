<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('employee_id')
                ->unique()
                ->constrained('employees')
                ->restrictOnDelete();

            $table->string('username', 50)->unique();

            $table->boolean('is_active')->default(true);

            $table->timestamp('last_login_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropUnique(['employee_id']);
            $table->dropUnique(['username']);

            $table->dropColumn([
                'employee_id',
                'username',
                'is_active',
                'last_login_at',
            ]);
        });
    }
};
