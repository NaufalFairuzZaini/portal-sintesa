<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
{
    Schema::create('surat_templates', function (Blueprint $table) {
        $table->id();
        $table->string('nama_template');
        
        // --- 2 BARIS INI YANG HARUS DITAMBAHKAN ---
        $table->string('file_path')->nullable(); // Untuk menyimpan lokasi file Word
        $table->json('variabel')->nullable();    // Untuk menyimpan daftar variabel seperti ["nomor_surat", "hari"]
        // -----------------------------------------
        
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('surat_templates');
    }
};