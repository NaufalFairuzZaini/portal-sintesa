<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arsip_dokumens', function (Blueprint $table) {
            if (!Schema::hasColumn('arsip_dokumens', 'nomor_surat')) {
                $table->string('nomor_surat', 100)->nullable()->after('judul');
            }
            if (!Schema::hasColumn('arsip_dokumens', 'isi_teks_ocr')) {
                $table->longText('isi_teks_ocr')->nullable()->after('file_path');
            }
            if (!Schema::hasColumn('arsip_dokumens', 'konfigurasi_ocr')) {
                $table->text('konfigurasi_ocr')->nullable()->after('isi_teks_ocr');
            }
            if (!Schema::hasColumn('arsip_dokumens', 'waktu_proses_detik')) {
                $table->float('waktu_proses_detik')->nullable()->after('konfigurasi_ocr');
            }
        });

        // FULLTEXT hanya ada di MySQL; di SQLite (testing) lewati saja,
        // pencarian arsip sudah punya fallback LIKE di controller.
        if (DB::getDriverName() === 'mysql') {
            $indexExists = DB::selectOne(
                "SELECT COUNT(*) AS c FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'arsip_dokumens'
                   AND INDEX_NAME = 'idx_arsip_fulltext'"
            );
            if (!$indexExists || (int) $indexExists->c === 0) {
                DB::statement('ALTER TABLE arsip_dokumens ADD FULLTEXT idx_arsip_fulltext (judul, nomor_surat, isi_teks_ocr)');
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $indexExists = DB::selectOne(
                "SELECT COUNT(*) AS c FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'arsip_dokumens'
                   AND INDEX_NAME = 'idx_arsip_fulltext'"
            );
            if ($indexExists && (int) $indexExists->c > 0) {
                DB::statement('ALTER TABLE arsip_dokumens DROP INDEX idx_arsip_fulltext');
            }
        }

        Schema::table('arsip_dokumens', function (Blueprint $table) {
            $table->dropColumn(['nomor_surat', 'isi_teks_ocr', 'konfigurasi_ocr', 'waktu_proses_detik']);
        });
    }
};