<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayats', function (Blueprint $table) {
            $table->string('metode')->default('token_bucket')->after('status');
            $table->integer('kapasitas_bucket')->nullable()->after('metode');
            $table->float('refill_rate', 8, 3)->nullable()->after('kapasitas_bucket');
            $table->float('waktu_tunggu', 8, 3)->default(0)->after('refill_rate');
            $table->float('durasi_kirim', 8, 3)->default(0)->after('waktu_tunggu');
        });
    }

    public function down(): void
    {
        Schema::table('riwayats', function (Blueprint $table) {
            $table->dropColumn([
                'metode',
                'kapasitas_bucket',
                'refill_rate',
                'waktu_tunggu',
                'durasi_kirim',
            ]);
        });
    }
};