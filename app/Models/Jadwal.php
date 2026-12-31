<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use HasFactory;
protected $fillable = [
        'tgl_kegiatan', 'jam', 'tgl_booking', 'tempat_kegiatan', 
        'nama_kegiatan', 'bidang_penyelenggara', 'keterangan'
    ];
}
