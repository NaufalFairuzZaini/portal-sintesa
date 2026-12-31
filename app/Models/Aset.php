<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aset extends Model
{
    use HasFactory;

    // Mengizinkan Laravel menyimpan data ke kolom-kolom ini
    protected $fillable = [
        'kode_aset', 
        'kode_npwp', 
        'nama_barang', 
        'kategori_barang', 
        'gambar_aset', 
        'qr_code',
        'jumlah', 
        'kondisi'
    ];
}