<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('closed_months', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->timestamp('closed_at');
            $table->foreignId('closed_by_user_id')->constrained('users');
            $table->timestamp('reopened_at')->nullable();
            $table->foreignId('reopened_by_user_id')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['year', 'month']);
        });

        Schema::create('month_changes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('closed_month_id')->constrained('closed_months');
            $table->string('record_type');
            $table->string('record_id');
            $table->string('action');
            $table->string('reason');
            $table->foreignId('actor_id')->constrained('users');
            $table->timestamp('created_at');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE closed_months ADD CONSTRAINT closed_months_month_range CHECK (month >= 1 AND month <= 12)');
            DB::statement('ALTER TABLE closed_months ADD CONSTRAINT closed_months_year_range CHECK (year >= 2000 AND year <= 2100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('month_changes');
        Schema::dropIfExists('closed_months');
    }
};
