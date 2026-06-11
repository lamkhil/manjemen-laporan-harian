<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // global = berlaku semua unit; bidang = di tingkat unit; sub_bidang = di tingkat sub unit.
            $table->string('scope_level', 16)->default('global')->after('sub_bidang_id');
        });

        // Backfill dari kolom tunggal lama (aditif, tidak menghapus data lama).
        foreach (DB::table('categories')->get(['id', 'bidang_id', 'sub_bidang_id']) as $cat) {
            if (! empty($cat->sub_bidang_id)) {
                DB::table('categories')->where('id', $cat->id)->update(['scope_level' => 'sub_bidang']);
                DB::table('category_sub_bidang')->insertOrIgnore([
                    'category_id' => $cat->id,
                    'sub_bidang_id' => $cat->sub_bidang_id,
                ]);
            } elseif (! empty($cat->bidang_id)) {
                DB::table('categories')->where('id', $cat->id)->update(['scope_level' => 'bidang']);
                DB::table('category_bidang')->insertOrIgnore([
                    'category_id' => $cat->id,
                    'bidang_id' => $cat->bidang_id,
                ]);
            } else {
                DB::table('categories')->where('id', $cat->id)->update(['scope_level' => 'global']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('scope_level');
        });
    }
};
