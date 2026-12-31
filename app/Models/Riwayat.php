<?php

namespace App\Models;

   use Illuminate\Database\Eloquent\Factories\HasFactory;
   use Illuminate\Database\Eloquent\Model;

   class Riwayat extends Model
   {
       use HasFactory;
      protected $fillable = [
    'target',
    'pesan',
    'status',
    'metode',
    'kapasitas_bucket',
    'refill_rate',
    'waktu_tunggu',
    'durasi_kirim',
];
   }
