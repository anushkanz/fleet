<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->date('sent_on');
            $table->timestamps();
            $table->unique(['user_id', 'sent_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_emails');
    }
};
