<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake('id_ID');

        // Akun guru demo, password: password
        foreach (['guru1' => 'Budi Santoso, S.Kom', 'guru2' => 'Siti Aminah, S.Pd', 'guru3' => 'Agus Prasetyo, S.T'] as $username => $nama) {
            User::firstOrCreate(['username' => $username], ['name' => $nama, 'password' => 'password', 'role' => 'guru']);
        }

        foreach ([['PKK', 'Produk Kreatif dan Kewirausahaan'], ['KJD', 'Komputer dan Jaringan Dasar'], ['BIN', 'Bahasa Indonesia'], ['MTK', 'Matematika'], ['PAI', 'Pendidikan Agama Islam']] as [$kode, $nama]) {
            Mapel::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        $nis = 24001;
        foreach (['X TKJ 1', 'X TKJ 2', 'XI RPL 1', 'XII TKJ 1'] as $namaKelas) {
            $kelas = Kelas::firstOrCreate(['nama' => $namaKelas]);
            if ($kelas->siswa()->exists()) {
                continue;
            }
            foreach (range(1, 12) as $_) {
                $jk = $faker->randomElement(['L', 'P']);
                Siswa::create([
                    'nis' => (string) $nis++,
                    'nama' => $faker->firstName($jk === 'L' ? 'male' : 'female').' '.$faker->lastName(),
                    'jenis_kelamin' => $jk,
                    'kelas_id' => $kelas->id,
                ]);
            }
        }
    }
}
