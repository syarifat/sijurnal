<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Siswa lulus/pindah tidak bisa dihapus (sudah punya absen), jadi dinonaktifkan.
        Schema::table('siswa', function (Blueprint $table) {
            $table->boolean('aktif')->default(true)->after('kelas_id');
        });
    }

    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn('aktif');
        });
    }
};
