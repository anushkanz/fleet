<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('entered_by_user_id')->nullable()->constrained('users');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users');
            $table->boolean('needs_second_review')->default(false);
            $table->timestamp('second_reviewed_at')->nullable();
            $table->foreignId('second_reviewed_by_user_id')->nullable()->constrained('users');
        });

        $created = DB::table('history_entries')
            ->where('record_type', 'expense')
            ->where('action', 'created')
            ->whereNotNull('actor_id')
            ->orderBy('id')
            ->get(['record_id', 'actor_id']);

        foreach ($created as $entry) {
            DB::table('expenses')
                ->where('ulid', $entry->record_id)
                ->whereNull('entered_by_user_id')
                ->update(['entered_by_user_id' => $entry->actor_id]);
        }
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entered_by_user_id');
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropConstrainedForeignId('second_reviewed_by_user_id');
            $table->dropColumn(['needs_second_review', 'second_reviewed_at']);
        });
    }
};
