<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use RefreshDatabase;

    private User $guruA;

    private User $guruB;

    private Kelas $tkj1;

    private Kelas $tkj2;

    private Mapel $mapel;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (range(1, 6) as $ke) {
            JamPelajaran::create(['jam_ke' => $ke, 'mulai' => '07:00', 'selesai' => '07:45']);
        }
        $this->guruA = User::create(['name' => 'Guru A', 'username' => 'a', 'password' => 'x', 'role' => 'guru']);
        $this->guruB = User::create(['name' => 'Guru B', 'username' => 'b', 'password' => 'x', 'role' => 'guru']);
        $this->tkj1 = Kelas::create(['nama' => 'X TKJ 1']);
        $this->tkj2 = Kelas::create(['nama' => 'X TKJ 2']);
        $this->mapel = Mapel::create(['nama' => 'KJD']);
        Siswa::create(['nis' => '1', 'nama' => 'Ani', 'kelas_id' => $this->tkj1->id]);
        Siswa::create(['nis' => '2', 'nama' => 'Budi', 'kelas_id' => $this->tkj1->id]);
        Siswa::create(['nis' => '3', 'nama' => 'Cici', 'kelas_id' => $this->tkj2->id]);
    }

    private function payload(array $kelas, int $dari, int $sampai, array $extra = []): array
    {
        return ['kelas' => $kelas, 'mapel_id' => $this->mapel->id, 'tanggal' => today()->toDateString(), 'jam_dari' => $dari, 'jam_sampai' => $sampai] + $extra;
    }

    public function test_kelas_gabungan_tersimpan_semua_hadir_kecuali_yang_diubah_lalu_ke_jurnal(): void
    {
        $budi = Siswa::where('nama', 'Budi')->first();

        $res = $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id, $this->tkj2->id], 1, 3, ['status' => [$budi->id => 'sakit']]));

        $absensi = Absensi::firstOrFail();
        $res->assertRedirect(route('jurnal.edit', $absensi));
        $this->assertSame((int) $this->guruA->id, (int) $absensi->guru_id);
        $this->assertCount(2, $absensi->kelas);
        $this->assertSame(['hadir' => 2, 'sakit' => 1], $absensi->detail->countBy('status')->sortKeys()->all());
    }

    public function test_siswa_nonaktif_tidak_masuk_absen_baru_tapi_riwayat_lama_tetap(): void
    {
        $budi = Siswa::where('nama', 'Budi')->first();
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id], 1, 1));
        $lama = Absensi::firstOrFail();

        // Admin menonaktifkan Budi lewat master data.
        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
        $this->actingAs($admin)->put('/admin/siswa/'.$budi->id, ['nis' => '2', 'nama' => 'Budi', 'kelas_id' => $this->tkj1->id, 'aktif' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $budi->fresh()->aktif);

        $this->actingAs($this->guruA)->get('/absensi/baru?'.http_build_query($this->payload([$this->tkj1->id], 2, 2)))
            ->assertOk()->assertSee('Ani')->assertDontSee('Budi');
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id], 2, 2));
        $this->assertSame(['Ani'], Absensi::latest('id')->first()->detail->pluck('siswa.nama')->all());

        // Absen lama yang sudah memuat Budi tidak berubah dan masih bisa diedit.
        $this->actingAs($this->guruA)->get('/absensi/'.$lama->id.'/edit')->assertOk()->assertSee('Budi');
    }

    public function test_guru_lain_isi_jam_beririsan_di_kelas_sama_diperingatkan_dan_butuh_konfirmasi(): void
    {
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id], 1, 3));

        // Guru B salah input jam ke-3 di kelas yang sama: ditahan.
        $this->actingAs($this->guruB)->post('/absensi', $this->payload([$this->tkj1->id], 3, 3))->assertSessionHas('error');
        $this->assertSame(1, Absensi::count());

        // Peringatan juga tampil sebelum menyimpan.
        $this->actingAs($this->guruB)->get('/absensi/baru?'.http_build_query($this->payload([$this->tkj1->id], 3, 3)))
            ->assertSee('Jam ini sudah terisi')->assertSee('Guru A');

        // Dengan konfirmasi (mis. team teaching) tetap bisa disimpan.
        $this->actingAs($this->guruB)->post('/absensi', $this->payload([$this->tkj1->id], 3, 3, ['konfirmasi' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(2, Absensi::count());
    }

    public function test_tidak_bentrok_bila_jam_atau_kelas_berbeda(): void
    {
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id], 1, 3));
        $this->actingAs($this->guruB)->post('/absensi', $this->payload([$this->tkj1->id], 4, 5))->assertSessionMissing('error');
        $this->actingAs($this->guruB)->post('/absensi', $this->payload([$this->tkj2->id], 1, 3))->assertSessionMissing('error');
        $this->assertSame(3, Absensi::count());
    }

    public function test_guru_yang_sama_di_dua_kelas_pada_jam_sama_diperingatkan(): void
    {
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id], 1, 2));
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj2->id], 2, 2))->assertSessionHas('error');
    }

    public function test_guru_tidak_bisa_mengubah_absensi_atau_jurnal_guru_lain(): void
    {
        $this->actingAs($this->guruA)->post('/absensi', $this->payload([$this->tkj1->id], 1, 1));
        $absensi = Absensi::firstOrFail();

        $this->actingAs($this->guruB)->get(route('absensi.edit', $absensi))->assertForbidden();
        $this->actingAs($this->guruB)->put(route('jurnal.update', $absensi), ['materi' => 'x'])->assertForbidden();
        $this->actingAs($this->guruB)->get('/admin/siswa')->assertForbidden();

        $this->actingAs($this->guruA)->put(route('jurnal.update', $absensi), ['materi' => 'Subnetting'])->assertRedirect(route('jurnal.index'));
        $this->assertSame('Subnetting', $absensi->fresh()->jurnal->materi);
    }
}
