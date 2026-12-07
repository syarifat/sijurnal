<?php

namespace Database\Seeders;

use App\Models\AlatAjar;
use App\Models\JamPelajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun awal. Ganti password setelah login pertama di server produksi.
        User::firstOrCreate(['username' => 'admin'], ['name' => 'Administrator', 'password' => 'password', 'role' => 'admin']);

        // Jam ke-1..10, 45 menit, istirahat setelah jam ke-4 dan ke-7 (sesuaikan lewat menu admin).
        $mulai = now()->setTime(7, 0);
        foreach (range(1, 10) as $ke) {
            if (in_array($ke, [5, 8])) {
                $mulai->addMinutes(15);
            }
            JamPelajaran::firstOrCreate(['jam_ke' => $ke], ['mulai' => $mulai->format('H:i'), 'selesai' => $mulai->addMinutes(45)->format('H:i')]);
        }

        // Contoh alat ajar tahun ajaran aktif (dibuat migration); admin menyesuaikan lewat menu Alat Ajar.
        foreach (['Susunan Bab / Program Tahunan' => 'setahun', 'Kisi-kisi Materi Pertemuan 1–14' => 'ganjil', 'Soal UTS Ganjil' => 'ganjil', 'Soal UAS Ganjil' => 'ganjil'] as $nama => $berlaku) {
            AlatAjar::firstOrCreate(['tahun_ajaran_id' => TahunAjaran::idAktif(), 'nama' => $nama], ['berlaku' => $berlaku]);
        }

        if (app()->isLocal()) {
            $this->call(MasterSeeder::class);
        }
    }
}
