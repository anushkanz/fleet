<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained('list_items');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('fuel_record_id')->nullable()->unique()->constrained('fuel_records');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fuel_record_id');
        });

        Schema::table('fuel_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });
    }
};
