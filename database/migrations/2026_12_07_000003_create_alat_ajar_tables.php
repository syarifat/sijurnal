<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alat ajar = dokumen yang wajib diupload setiap guru per tahun ajaran (susunan bab, kisi-kisi, soal UTS/UAS, ...).
 * Menggantikan checkbox "indikator alat ajar" di jurnal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alat_ajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->string('nama');
            $table->string('keterangan', 500)->nullable();
            $table->string('berlaku', 10)->default('setahun'); // setahun | ganjil | genap
            $table->date('batas')->nullable();
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'nama']);
        });

        // Satu file per guru per alat ajar; upload ulang mengganti file lama.
        Schema::create('alat_ajar_upload', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alat_ajar_id')->constrained('alat_ajar')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('users')->restrictOnDelete();
            $table->string('path');
            $table->string('nama_file');
            $table->unsignedBigInteger('ukuran');
            $table->timestamps();
            $table->unique(['alat_ajar_id', 'guru_id']);
        });

        Schema::dropIfExists('indikator_jurnal');
        Schema::dropIfExists('indikator_alat_ajar');
    }

    public function down(): void
    {
        Schema::dropIfExists('alat_ajar_upload');
        Schema::dropIfExists('alat_ajar');

        Schema::create('indikator_alat_ajar', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->timestamps();
        });
        Schema::create('indikator_jurnal', function (Blueprint $table) {
            $table->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $table->foreignId('indikator_alat_ajar_id')->constrained('indikator_alat_ajar')->restrictOnDelete();
            $table->primary(['jurnal_id', 'indikator_alat_ajar_id']);
        });
    }
};
