<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('security_logs')) {
            return;
        }

        Schema::create('security_logs', function (Blueprint $table) {
            $table->id();
            $table->string('guard');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('description')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['guard', 'user_id']);
            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_logs');
    }
};
