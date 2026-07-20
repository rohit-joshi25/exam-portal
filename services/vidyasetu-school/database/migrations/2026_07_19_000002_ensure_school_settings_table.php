<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** School-service owned table. Safe on shared DBs: no-op when table already exists. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('school_settings')) {
            return;
        }

        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'key']);
            $table->index('school_id');
        });
    }

    public function down(): void
    {
        // Do not drop shared production tables from this service.
    }
};
