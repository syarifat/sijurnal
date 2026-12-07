<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->timestamps();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->string('nis', 30)->unique();
            $table->string('nama');
            $table->char('jenis_kelamin', 1)->nullable(); // L | P
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->nullable();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('jam_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('jam_ke')->unique();
            $table->time('mulai');
            $table->time('selesai');
            $table->timestamps();
        });

        Schema::create('indikator_alat_ajar', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->timestamps();
        });

        // Satu sesi absensi: guru + mapel + tanggal + rentang jam ke-, bisa untuk beberapa kelas sekaligus.
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->unsignedTinyInteger('jam_dari');
            $table->unsignedTinyInteger('jam_sampai');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('absensi_kelas', function (Blueprint $table) {
            $table->foreignId('absensi_id')->constrained('absensi')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->primary(['absensi_id', 'kelas_id']);
        });

        Schema::create('absensi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_id')->constrained('absensi')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->restrictOnDelete();
            $table->string('status', 10)->default('hadir'); // hadir | izin | sakit | alpa
            $table->string('keterangan')->nullable();
            $table->unique(['absensi_id', 'siswa_id']);
        });

        Schema::create('jurnal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_id')->unique()->constrained('absensi')->cascadeOnDelete();
            $table->text('materi');
            $table->text('kegiatan')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('indikator_jurnal', function (Blueprint $table) {
            $table->foreignId('jurnal_id')->constrained('jurnal')->cascadeOnDelete();
            $table->foreignId('indikator_alat_ajar_id')->constrained('indikator_alat_ajar')->restrictOnDelete();
            $table->primary(['jurnal_id', 'indikator_alat_ajar_id']);
        });
    }

    public function down(): void
    {
        foreach (['indikator_jurnal', 'jurnal', 'absensi_siswa', 'absensi_kelas', 'absensi', 'indikator_alat_ajar', 'jam_pelajaran', 'mapel', 'siswa', 'kelas'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
