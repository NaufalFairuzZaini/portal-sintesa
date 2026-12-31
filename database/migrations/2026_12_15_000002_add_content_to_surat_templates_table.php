<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom content ada di database produksi (SQL dump ketiga versi) dan
     * dipakai TemplateSuratController@store, tetapi tidak pernah dibuat
     * oleh migration mana pun. Tanpa migration ini, instalasi fresh
     * gagal saat upload template surat.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('surat_templates', 'content')) {
            Schema::table('surat_templates', function (Blueprint $table) {
                $table->text('content')->nullable()->after('variabel');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('surat_templates', 'content')) {
            Schema::table('surat_templates', function (Blueprint $table) {
                $table->dropColumn('content');
            });
        }
    }
};
