<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Hasil merge: migration create_surat_templates ternyata sudah membuat
        // kolom file_path & variabel, jadi penambahan di sini harus dijaga
        // hasColumn agar migrate:fresh tidak gagal "duplicate column".
        Schema::table('surat_templates', function (Blueprint $table) {
            if (!Schema::hasColumn('surat_templates', 'file_path')) {
                $table->string('file_path')->nullable()->after('nama_template');
            }
            if (!Schema::hasColumn('surat_templates', 'variabel')) {
                $table->json('variabel')->nullable()->after('file_path');
            }
        });
    }

    public function down()
    {
        // Kolom ini dibuat oleh migration create_surat_templates, jadi
        // rollback migration ini tidak menghapusnya.
    }
};
