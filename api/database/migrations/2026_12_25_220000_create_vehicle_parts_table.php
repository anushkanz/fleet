<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_parts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->string('kind');
            $table->date('fitted_on');
            $table->unsignedInteger('fitted_mileage');
            $table->string('position');
            $table->unsignedInteger('life_km');
            $table->unsignedInteger('life_months');
            $table->timestamp('replaced_at')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('vehicle_parts');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_parts');
    }
};
