<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\JamPelajaran;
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

        foreach (['Modul Ajar / RPP', 'Buku Paket', 'LKPD', 'Proyektor / LCD', 'Komputer / Laptop', 'Alat Praktik'] as $nama) {
            Indikator::firstOrCreate(['nama' => $nama]);
        }

        if (app()->isLocal()) {
            $this->call(MasterSeeder::class);
        }
    }
}
