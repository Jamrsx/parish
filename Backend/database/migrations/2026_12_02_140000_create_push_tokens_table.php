<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Expo push tokens of the phones a user is logged in on, so app notifications
 * also show on the phone when the app is closed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('push_tokens')) {
            return;
        }

        Schema::create('push_tokens', function (Blueprint $table) {
            $table->id('push_token_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('token', 255)->unique();
            $table->string('platform', 20)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_tokens');
    }
};
