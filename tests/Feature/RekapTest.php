<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\SimpleExcel\SimpleExcelReader;
use Tests\TestCase;

class RekapTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private Kelas $kelas;

    private Siswa $ani;

    private Siswa $budi;

    protected function setUp(): void
    {
        parent::setUp();
        JamPelajaran::create(['jam_ke' => 1, 'mulai' => '07:00', 'selesai' => '07:45']);
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
        $this->guru = User::create(['name' => 'Guru A', 'username' => 'a', 'password' => 'x', 'role' => 'guru']);
        $this->kelas = Kelas::create(['nama' => 'X TKJ 1']);
        $mapel = Mapel::create(['nama' => 'KJD']);
        $this->ani = Siswa::create(['nis' => '1', 'nama' => 'Ani', 'kelas_id' => $this->kelas->id]);
        $this->budi = Siswa::create(['nis' => '2', 'nama' => 'Budi', 'kelas_id' => $this->kelas->id]);

        // Dua sesi bulan ini (Budi sakit sekali), satu sesi bulan lalu yang tidak boleh ikut terhitung.
        foreach ([[today(), 'sakit'], [today(), 'hadir'], [today()->subMonthNoOverflow()->startOfMonth(), 'alpa']] as $i => [$tgl, $budi]) {
            $a = Absensi::create(['guru_id' => $this->guru->id, 'mapel_id' => $mapel->id, 'tanggal' => $tgl, 'jam_dari' => 1, 'jam_sampai' => 1]);
            $a->kelas()->attach($this->kelas->id);
            $a->detail()->createMany([['siswa_id' => $this->ani->id, 'status' => 'hadir'], ['siswa_id' => $this->budi->id, 'status' => $budi]]);
            if ($i === 0) {
                $a->jurnal()->create(['materi' => 'Subnetting']);
            }
        }
    }

    public function test_rekap_kehadiran_per_kelas_dan_per_siswa_sesuai_periode(): void
    {
        $this->actingAs($this->admin)->get('/admin/rekap/kehadiran')->assertOk()
            ->assertViewHas('tabel', fn ($t) => $t['baris'] === [['X TKJ 1', 2, 3, 0, 1, 0, 4, 75.0]]);

        $this->actingAs($this->admin)->get('/admin/rekap/kehadiran?kelas='.$this->kelas->id)->assertOk()
            ->assertViewHas('tabel', fn ($t) => $t['baris'] === [
                [1, '1', 'Ani', 2, 0, 0, 0, 2, 100.0],
                [2, '2', 'Budi', 1, 0, 1, 0, 2, 50.0],
            ]);
    }

    public function test_rekap_per_siswa_menyembunyikan_siswa_nonaktif_tanpa_absen_di_periode(): void
    {
        $this->budi->update(['aktif' => false]);
        Siswa::create(['nis' => '3', 'nama' => 'Cici', 'kelas_id' => $this->kelas->id, 'aktif' => false]);
        $nama = fn ($t) => array_column($t['baris'], 2);

        // Budi nonaktif tapi punya absen bulan ini: tetap tampil. Cici nonaktif tanpa absen: disembunyikan.
        $this->actingAs($this->admin)->get('/admin/rekap/kehadiran?kelas='.$this->kelas->id)
            ->assertViewHas('tabel', fn ($t) => $nama($t) === ['Ani', 'Budi']);

        // Periode tanpa absen sama sekali: hanya siswa aktif.
        $kosong = today()->addYear()->toDateString();
        $this->actingAs($this->admin)->get('/admin/rekap/kehadiran?'.http_build_query(['kelas' => $this->kelas->id, 'dari' => $kosong, 'sampai' => $kosong]))
            ->assertViewHas('tabel', fn ($t) => $nama($t) === ['Ani']);
    }

    public function test_rekap_jurnal_per_guru_dan_export(): void
    {
        $this->actingAs($this->admin)->get('/admin/rekap/jurnal')->assertOk()
            ->assertViewHas('tabel', fn ($t) => $t['baris'] === [['Guru A', 2, 1, 1, 50.0]]);

        $this->actingAs($this->admin)->get('/admin/rekap/jurnal?guru='.$this->guru->id)->assertOk()->assertSee('Subnetting')->assertSee('(jurnal belum diisi)');
        $xlsx = $this->actingAs($this->admin)->get('/admin/rekap/kehadiran?format=xlsx')->assertOk()->assertDownload();
        $rows = SimpleExcelReader::create($xlsx->baseResponse->getFile()->getPathname(), 'xlsx')->getRows()->all();
        $this->assertSame(['Kelas' => 'X TKJ 1', 'Sesi' => 2, 'Hadir' => 3], array_slice($rows[0], 0, 3));
        $this->actingAs($this->admin)->get('/admin/rekap/jurnal?format=cetak')->assertOk()->assertSee('Rekap Jurnal per Guru');
        $this->actingAs($this->guru)->get('/admin/rekap/kehadiran')->assertForbidden();
    }
}
