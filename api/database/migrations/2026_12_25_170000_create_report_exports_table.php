<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->string('report');
            $table->string('format');
            $table->boolean('include_charts');
            $table->date('from_date');
            $table->date('to_date');
            $table->string('vehicle')->nullable();
            $table->string('vehicle_group')->nullable();
            $table->string('driver')->nullable();
            $table->string('status');
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime')->nullable();
            $table->string('failure_message')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};
