<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArsipDokumen extends Model
{
    use HasFactory;

    protected $table = 'arsip_dokumens';

    protected $guarded = [];

    protected $fillable = [
        'judul',
        'nomor_surat',
        'keterangan',
        'kategori',
        'file_path',
        'isi_teks_ocr',
        'konfigurasi_ocr',
        'waktu_proses_detik',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}