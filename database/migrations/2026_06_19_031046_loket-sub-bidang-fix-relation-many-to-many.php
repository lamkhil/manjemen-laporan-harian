<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loket_sub_bidang', function (Blueprint $table) {
            $table->id();

            $table->foreignId('loket_id')
                ->constrained('lokets')
                ->cascadeOnDelete();

            $table->foreignId('sub_bidang_id')
                ->constrained('sub_bidangs')
                ->cascadeOnDelete();


            $table->integer('sort_order')->default(0);

            $table->timestamps();

            $table->unique([
                'loket_id',
                'sub_bidang_id'
            ]);
        });

        $subBidangIds = DB::table('sub_bidangs')
            ->pluck('id');

        $lokets = DB::table('lokets')
            ->select('id', 'sub_bidang_id')
            ->get();

        foreach ($lokets as $loket) {

            // Loket global
            if (is_null($loket->sub_bidang_id)) {

                foreach ($subBidangIds as $subBidangId) {

                    DB::table('loket_sub_bidang')
                        ->insert([
                            'loket_id'      => $loket->id,
                            'sub_bidang_id' => $subBidangId,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ]);
                }

                continue;
            }

            // Loket spesifik
            DB::table('loket_sub_bidang')
                ->insert([
                    'loket_id'      => $loket->id,
                    'sub_bidang_id' => $loket->sub_bidang_id,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
        }

        Schema::table('lokets', function (Blueprint $table) {

            $table->dropForeign(['sub_bidang_id']);
            $table->dropColumn('sub_bidang_id');
        });
    }

    public function down(): void
    {
        Schema::table('lokets', function (Blueprint $table) {

            $table->foreignId('sub_bidang_id')
                ->nullable()
                ->after('name')
                ->constrained('sub_bidangs')
                ->nullOnDelete();
        });

        $relations = DB::table('loket_sub_bidang')
            ->orderBy('id')
            ->get()
            ->groupBy('loket_id');

        foreach ($relations as $loketId => $items) {

            // Ambil relasi pertama saja untuk rollback
            $first = $items->first();

            DB::table('lokets')
                ->where('id', $loketId)
                ->update([
                    'sub_bidang_id' => $first->sub_bidang_id,
                ]);
        }

        Schema::dropIfExists('loket_sub_bidang');
    }
};
