<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('employee_id', 40)->primary();
                $table->string('token_hash', 64); // SHA-256 hash — raw token never stored in DB
                $table->timestamp('expires_at');
                $table->timestamp('created_at')->nullable();

                $table->index('expires_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
