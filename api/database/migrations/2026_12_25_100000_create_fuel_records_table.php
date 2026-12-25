<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->unsignedInteger('weekly_quota_hundredths')->nullable();
        });

        Schema::create('fuel_records', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->date('fuel_date');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->unsignedInteger('mileage');
            $table->unsignedInteger('litres_hundredths');
            $table->unsignedInteger('cost_cents');
            $table->boolean('full_tank');
            $table->string('method');
            $table->char('card_last_four', 4)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE fuel_records ADD CONSTRAINT fuel_records_litres_positive CHECK (litres_hundredths > 0)');
            DB::statement("ALTER TABLE fuel_records ADD CONSTRAINT fuel_records_card_last_four_digits CHECK (card_last_four IS NULL OR card_last_four ~ '^[0-9]{4}$')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_records');

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('weekly_quota_hundredths');
        });
    }
};
