<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_template',
        'content',      // Harus ada
        'file_path',    // Harus ada
        'variabel'      // Harus ada
    ];
}