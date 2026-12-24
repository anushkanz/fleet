<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        }

        Schema::create('fleet_jobs', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('purpose');
            $table->string('destination');
            $table->timestampTz('planned_start');
            $table->timestampTz('planned_end');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('driver_id')->constrained('drivers');
            $table->boolean('warnings_confirmed')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE fleet_jobs
                ADD CONSTRAINT jobs_vehicle_no_overlap
                EXCLUDE USING gist (
                    vehicle_id WITH =,
                    tstzrange(planned_start, planned_end, '[)') WITH &&
                )
                WHERE (cancelled_at IS NULL)
            SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE fleet_jobs
                ADD CONSTRAINT jobs_driver_no_overlap
                EXCLUDE USING gist (
                    driver_id WITH =,
                    tstzrange(planned_start, planned_end, '[)') WITH &&
                )
                WHERE (cancelled_at IS NULL)
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_jobs');
    }
};
