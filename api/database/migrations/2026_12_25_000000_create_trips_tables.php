<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->date('trip_date');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('driver_id')->constrained('drivers');
            $table->unsignedInteger('start_mileage');
            $table->unsignedInteger('end_mileage');
            $table->string('details');
            $table->string('use');
            $table->foreignId('job_id')->nullable()->constrained('fleet_jobs');
            $table->string('mismatch_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('trip_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('key');
            $table->string('request_hash', 64);
            $table->foreignId('trip_id')->constrained('trips');
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE trips ADD CONSTRAINT trips_end_not_below_start CHECK (end_mileage >= start_mileage)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_idempotency_keys');
        Schema::dropIfExists('trips');
    }
};
