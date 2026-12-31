<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
    {
        Schema::create('jadwals', function (Blueprint $table) {
            $table->id();
            $table->string('tgl_kegiatan')->nullable();
            $table->string('jam')->nullable();
            $table->string('tgl_booking')->nullable();
            $table->string('tempat_kegiatan')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->string('bidang_penyelenggara')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('jadwals');
    }
};
