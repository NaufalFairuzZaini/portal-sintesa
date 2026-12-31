<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('arsip_dokumens', function (Blueprint $table) {
        // Menambahkan kolom user_id. 
        // nullable() penting agar arsip lama yang belum punya user tidak error.
        // constrained() otomatis merelasikannya ke tabel 'users'
        $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
    });
}

public function down()
{
    // SQLite tidak mendukung dropForeign; cukup dropColumn di sana.
    if (DB::getDriverName() === 'mysql') {
        Schema::table('arsip_dokumens', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
    }
    Schema::table('arsip_dokumens', function (Blueprint $table) {
        $table->dropColumn('user_id');
    });
}
};
