<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->string('type');
            $table->string('number');
            $table->date('starts_on');
            $table->date('expires_on');
            $table->foreignId('stored_file_id')->constrained('stored_files');
            $table->boolean('current')->default(true);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX vehicle_documents_one_current ON vehicle_documents (vehicle_id, type) WHERE current = true');
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_documents');
    }
};
