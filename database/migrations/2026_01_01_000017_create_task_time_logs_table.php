<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Server-recorded task timer table (`task_time_logs`).
     * Elapsed duration (`duration_seconds`) is ALWAYS computed server-side from
     * `started_at` -> `stopped_at` — never trusted from client JavaScript.
     */
    public function up(): void
    {
        Schema::create('task_time_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('stopped_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['task_id', 'user_id']);
            $table->index(['user_id', 'stopped_at']); // Fast lookup for active running timer
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_time_logs');
    }
};
