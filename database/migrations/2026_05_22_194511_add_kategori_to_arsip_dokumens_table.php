<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('arsip_dokumens', function (Blueprint $table) {
            // Menambahkan kolom kategori setelah kolom file_path
            $table->string('kategori')->nullable()->after('file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('arsip_dokumens', function (Blueprint $table) {
            // Menghapus kolom kategori jika terjadi rollback
            $table->dropColumn('kategori');
        });
    }
};