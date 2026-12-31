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
        Schema::create('asets', function (Blueprint $table) {
            $table->id();
            // Kode unik untuk di-generate jadi QR Code nanti
            $table->string('kode_aset')->unique(); 
            
            // Kebutuhan khusus yang Anda minta
            $table->string('kode_npwp')->nullable(); 
            $table->string('nama_barang');
            $table->string('kategori_barang');
            $table->string('gambar_aset')->nullable(); // Menyimpan path gambar
            $table->string('qr_code')->nullable();     // Menyimpan path gambar QR
            
            // Info tambahan standar gudang
            $table->integer('jumlah')->default(1);
            $table->string('kondisi')->default('Baik'); // Baik, Rusak Ringan, Rusak Berat
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asets');
    }
};
