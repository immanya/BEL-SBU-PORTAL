<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('milestones')->nullOnDelete();
            $table->foreignId('parent_task_id')->nullable()->constrained('tasks')->cascadeOnDelete(); // Subtasks
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();

            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('pending'); // pending, in_progress, in_review, completed, blocked
            $table->string('priority', 20)->default('medium'); // low, medium, high, critical
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->date('due_date');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['assigned_to', 'status', 'due_date']);
            $table->index(['project_id', 'status']);
            $table->index('milestone_id');
            $table->index('parent_task_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
