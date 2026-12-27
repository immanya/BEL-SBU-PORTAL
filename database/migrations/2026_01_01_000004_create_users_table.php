<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id', 40)->unique(); // Primary intranet login identifier
            $table->string('name', 150);
            $table->string('email', 150)->nullable()->unique();
            $table->string('designation', 120)->nullable();
            $table->string('phone_ext', 30)->nullable();

            $table->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('sbu_id')->nullable()->constrained('sbus')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('password');

            // Security controls (Module 3)
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->boolean('must_change_password')->default(true);
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['sbu_id', 'department_id', 'is_active']);
            $table->index(['role_id', 'is_active']);
            $table->index('manager_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
