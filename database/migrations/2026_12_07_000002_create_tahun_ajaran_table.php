<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 9)->unique(); // 2026/2027
            $table->date('mulai');       // awal semester ganjil
            $table->date('mulai_genap');
            $table->date('selesai');
            $table->boolean('aktif')->default(false);
            $table->timestamps();
        });

        // Tahun ajaran berjalan (mulai Juli) jadi tahun aktif; kelas yang sudah ada dimasukkan ke sini.
        $awal = now()->month >= 7 ? now()->year : now()->year - 1;
        $id = DB::table('tahun_ajaran')->insertGetId([
            'nama' => $awal.'/'.($awal + 1),
            'mulai' => "{$awal}-07-01",
            'mulai_genap' => ($awal + 1).'-01-01',
            'selesai' => ($awal + 1).'-06-30',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Nama kelas dipakai ulang tiap tahun: unik per tahun ajaran, bukan global.
        Schema::table('kelas', fn (Blueprint $table) => $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->after('id'));
        DB::table('kelas')->update(['tahun_ajaran_id' => $id]);
        Schema::table('kelas', function (Blueprint $table) {
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable(false)->change();
            $table->foreign('tahun_ajaran_id')->references('id')->on('tahun_ajaran')->restrictOnDelete();
            $table->dropUnique(['nama']);
            $table->unique(['tahun_ajaran_id', 'nama']);
        });

        // Kelas siswa saat absen dicatat, supaya rekap tetap benar setelah siswa naik/pindah kelas.
        // Absen lama diisi kelas siswa saat ini (kelas sebelumnya memang tidak pernah tercatat).
        Schema::table('absensi_siswa', fn (Blueprint $table) => $table->unsignedBigInteger('kelas_id')->nullable()->after('siswa_id'));
        DB::table('absensi_siswa')->update(['kelas_id' => DB::raw('(select kelas_id from siswa where siswa.id = absensi_siswa.siswa_id)')]);
        Schema::table('absensi_siswa', function (Blueprint $table) {
            $table->unsignedBigInteger('kelas_id')->nullable(false)->change();
            $table->foreign('kelas_id')->references('id')->on('kelas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('absensi_siswa', function (Blueprint $table) {
            $table->dropForeign(['kelas_id']);
            $table->dropColumn('kelas_id');
        });
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropForeign(['tahun_ajaran_id']);
            $table->dropUnique(['tahun_ajaran_id', 'nama']);
            $table->dropColumn('tahun_ajaran_id');
            $table->unique('nama');
        });
        Schema::dropIfExists('tahun_ajaran');
    }
};
