<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_realistis_valid_dan_tidak_dobel_saat_dijalankan_ulang(): void
    {
        $this->seed(MasterSeeder::class);
        $hitung = fn () => [Kelas::count(), Mapel::count(), User::count(), Siswa::count()];
        $awal = $hitung();

        [$kelas, $mapel, $guru, $siswa] = $awal;
        $this->assertSame([24, 20, 38], [$kelas, $mapel, $guru]);
        $this->assertGreaterThanOrEqual(24 * 30, $siswa);
        $this->assertLessThanOrEqual(24 * 36, $siswa);

        // Setiap kelas 30–36 siswa, NIS & nama unik, NIS = angkatan + kode jurusan + urut.
        Kelas::withCount('siswa')->get()->each(fn ($k) => $this->assertTrue($k->siswa_count >= 30 && $k->siswa_count <= 36, $k->nama));
        $this->assertSame($siswa, Siswa::distinct()->count('nis'));
        $this->assertSame($siswa, Siswa::distinct()->count('nama'));
        $this->assertMatchesRegularExpression('/^\d{2}0[1-4]\d{3}$/', Siswa::value('nis'));

        // Username lolos aturan master guru: NIP 18 digit (ASN) atau nama_belakang (honorer). Password semua "password".
        User::all()->each(function ($u) {
            $this->assertMatchesRegularExpression('/^(\d{18}|[a-z]+_[a-z]+)$/', $u->username);
            $this->assertTrue(Hash::check('password', $u->password), $u->username);
        });
        $this->assertTrue(User::where('username', 'anisa_rahmawati')->exists());

        $this->seed(MasterSeeder::class);
        $this->assertSame($awal, $hitung());
    }
}
