<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('registration_number');
            $table->string('registration_key')->unique();
            $table->foreignId('vehicle_type_id')->constrained('list_items');
            $table->foreignId('vehicle_group_id')->constrained('list_items');
            $table->foreignId('fuel_type_id')->constrained('list_items');
            $table->string('ownership');
            $table->string('status');
            $table->unsignedInteger('tank_size');
            $table->unsignedInteger('current_mileage');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
