<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_type_plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vehicle_type_id')->constrained('list_items');
            $table->string('name');
            $table->unsignedInteger('interval_km');
            $table->unsignedInteger('interval_months');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('service_plans', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('service_type_plan_id')->nullable()->constrained('service_type_plans');
            $table->string('name');
            $table->unsignedInteger('interval_km');
            $table->unsignedInteger('interval_months');
            $table->date('started_on');
            $table->unsignedInteger('started_mileage');
            $table->date('last_serviced_on');
            $table->unsignedInteger('last_serviced_mileage');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('service_plan_id')->constrained('service_plans');
            $table->date('serviced_on');
            $table->unsignedInteger('mileage');
            $table->string('work_done');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX service_type_plans_type_name_active ON service_type_plans (vehicle_type_id, name) WHERE cancelled_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX service_plans_vehicle_name_active ON service_plans (vehicle_id, name) WHERE cancelled_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
        Schema::dropIfExists('service_plans');
        Schema::dropIfExists('service_type_plans');
    }
};
