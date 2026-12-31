<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
 {
     Schema::create('arsip_dokumens', function (Blueprint $table) {
         $table->id();
         $table->string('judul');
         $table->text('keterangan')->nullable();
         $table->string('file_path'); // Untuk menyimpan lokasi file PDF di server
         $table->timestamps();
     });
 }

    public function down()
    {
        Schema::dropIfExists('arsip_dokumens');
    }
};