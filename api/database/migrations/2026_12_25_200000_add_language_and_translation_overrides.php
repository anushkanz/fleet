<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('language', 8)->default('en')->after('email');
        });

        Schema::create('translation_overrides', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('locale', 8);
            $table->text('key');
            $table->text('value');
            $table->timestamps();
            $table->unique(['locale', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_overrides');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('language');
        });
    }
};
