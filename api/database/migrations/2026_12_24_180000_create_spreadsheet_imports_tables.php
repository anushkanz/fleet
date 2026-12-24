<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_documents', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
        });

        Schema::create('spreadsheet_imports', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('kind');
            $table->foreignId('imported_by')->constrained('users');
            $table->timestamp('undone_at')->nullable();
            $table->string('undo_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('spreadsheet_import_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spreadsheet_import_id')->constrained('spreadsheet_imports');
            $table->string('record_type');
            $table->ulid('record_ulid');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spreadsheet_import_records');
        Schema::dropIfExists('spreadsheet_imports');

        Schema::table('vehicle_documents', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'cancellation_reason']);
        });
    }
};
