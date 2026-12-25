<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('friendships', function (Blueprint $table) {
            $table->string('pair_key', 45)->nullable()->after('addressee_id');
        });

        // Backfill existing rows before enforcing uniqueness
        DB::table('friendships')->orderBy('id')->each(function (object $row): void {
            $low = min($row->requester_id, $row->addressee_id);
            $high = max($row->requester_id, $row->addressee_id);

            DB::table('friendships')
                ->where('id', $row->id)
                ->update(['pair_key' => "{$low}:{$high}"]);
        });

        Schema::table('friendships', function (Blueprint $table) {
            $table->string('pair_key', 45)->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('friendships', function (Blueprint $table) {
            $table->dropUnique(['pair_key']);
            $table->dropColumn('pair_key');
        });
    }
};
