<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->date('incident_date');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->foreignId('driver_id')->constrained('drivers');
            $table->string('place');
            $table->string('description');
            $table->string('police_station');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('incident_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents');
            $table->foreignId('stored_file_id')->constrained('stored_files');
            $table->timestamps();
            $table->unique(['incident_id', 'stored_file_id']);
        });

        Schema::create('incident_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->unique()->constrained('incidents');
            $table->unsignedInteger('amount_cents');
            $table->string('issued_by');
            $table->foreignId('supplier_id')->constrained('list_items');
            $table->foreignId('photo_file_id')->constrained('stored_files');
            $table->string('status');
            $table->string('close_details')->nullable();
            $table->timestamps();
        });

        Schema::create('incident_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->unique()->constrained('incidents');
            $table->string('status');
            $table->timestamps();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('incident_fine_id')->nullable()->unique()->constrained('incident_fines');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE expenses DROP CONSTRAINT IF EXISTS expenses_amount_positive');
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_non_negative CHECK (amount_cents >= 0)');
            DB::statement('ALTER TABLE incident_fines ADD CONSTRAINT incident_fines_amount_positive CHECK (amount_cents > 0)');
            DB::statement("ALTER TABLE incident_fines ADD CONSTRAINT incident_fines_issued_by CHECK (issued_by IN ('police', 'court', 'other'))");
            DB::statement("ALTER TABLE incident_fines ADD CONSTRAINT incident_fines_status CHECK (status IN ('open', 'paid', 'court_appearance_needed', 'closed_without_payment'))");
            DB::statement("ALTER TABLE incident_claims ADD CONSTRAINT incident_claims_status CHECK (status IN ('open', 'claimed', 'got_paid', 'refused'))");
        }
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('incident_fine_id');
        });

        Schema::dropIfExists('incident_claims');
        Schema::dropIfExists('incident_fines');
        Schema::dropIfExists('incident_files');
        Schema::dropIfExists('incidents');

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE expenses DROP CONSTRAINT IF EXISTS expenses_amount_non_negative');
            DB::statement('ALTER TABLE expenses ADD CONSTRAINT expenses_amount_positive CHECK (amount_cents > 0)');
        }
    }
};
