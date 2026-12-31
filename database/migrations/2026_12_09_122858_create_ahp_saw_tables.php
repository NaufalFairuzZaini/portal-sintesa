<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Kriteria (Dikelola Superadmin)
        Schema::create('kriterias', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique(); // C1, C2, C3, C4
            $table->string('nama_kriteria');
            $table->enum('atribut', ['benefit', 'cost'])->default('benefit');
            $table->decimal('bobot_ahp', 8, 5)->default(0); // Hasil hitung AHP
            $table->timestamps();
        });

        // 2. Tabel Pilihan Sub-Kriteria / Skala Nilai (Untuk Dropdown Form IKM)
        Schema::create('sub_kriterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_id')->constrained('kriterias')->onDelete('cascade');
            $table->string('nama_pilihan'); // Misal: "Operasional Berhenti Total"
            $table->integer('nilai'); // Skala 1 - 5
            $table->timestamps();
        });

        // 3. Tabel Matriks Perbandingan Berpasangan AHP
        Schema::create('ahp_perbandingans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_1_id')->constrained('kriterias')->onDelete('cascade');
            $table->foreignId('kriteria_2_id')->constrained('kriterias')->onDelete('cascade');
            $table->decimal('nilai_perbandingan', 8, 4); // Skala Saaty 1 - 9 atau 1/9
            $table->timestamps();
        });

        // 4. Tabel Nilai Kriteria per Tiket Pengaduan (Matriks Keputusan X_ij)
        Schema::create('pengaduan_nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')->constrained('pengaduans')->onDelete('cascade');
            $table->foreignId('kriteria_id')->constrained('kriterias')->onDelete('cascade');
            $table->integer('nilai');
            $table->timestamps();
        });

        // 5. Tambahkan kolom skor_saw & ranking pada tabel pengaduans
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->decimal('skor_saw', 8, 5)->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->dropColumn('skor_saw');
        });
        Schema::dropIfExists('pengaduan_nilais');
        Schema::dropIfExists('ahp_perbandingans');
        Schema::dropIfExists('sub_kriterias');
        Schema::dropIfExists('kriterias');
    }
};