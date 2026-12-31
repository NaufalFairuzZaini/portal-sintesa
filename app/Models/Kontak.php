<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kontak extends Model
{
    use HasFactory;
    
    // Izinkan kolom nomor untuk diisi secara otomatis
    protected $fillable = ['nomor', 'nama'];
    
}