<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_items', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('list');
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['list', 'name']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->json('reminder_days');
            $table->string('daily_email_time')->nullable();
            $table->boolean('second_review')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('list_items');
    }
};
