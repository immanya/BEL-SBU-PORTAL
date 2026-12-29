<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('recipient_type', 10)->default('to'); // to | cc
            $table->string('folder', 20)->default('inbox'); // inbox | trash
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->boolean('is_starred')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['message_id', 'recipient_id', 'recipient_type']);
            $table->index(['recipient_id', 'folder', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_recipients');
    }
};
