<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\KenaikanKelasController;
use App\Models\Absensi;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahunAjaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private TahunAjaran $lama;

    private TahunAjaran $baru;

    protected function setUp(): void
    {
        parent::setUp();
        JamPelajaran::create(['jam_ke' => 1, 'mulai' => '07:00', 'selesai' => '07:45']);
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
        $this->guru = User::create(['name' => 'Guru', 'username' => 'guru', 'password' => 'x', 'role' => 'guru']);
        $this->lama = TahunAjaran::firstOrFail(); // dibuat migration, aktif
        $this->baru = TahunAjaran::create(['nama' => 'XXXX/YYYY', 'mulai' => $this->lama->mulai->copy()->addYear(), 'mulai_genap' => $this->lama->mulai_genap->copy()->addYear(), 'selesai' => $this->lama->selesai->copy()->addYear(), 'aktif' => false]);
    }

    public function test_migration_membuat_tahun_aktif_dan_kelas_baru_otomatis_masuk_ke_sana(): void
    {
        $this->assertSame(1, (int) $this->lama->aktif);
        $this->assertSame($this->lama->id, Kelas::create(['nama' => 'X TKJ 1'])->tahun_ajaran_id);
        $this->assertSame('ganjil', $this->lama->semester($this->lama->mulai));
        $this->assertSame('genap', $this->lama->semester($this->lama->mulai_genap));
        $this->assertSame([$this->lama->mulai->toDateString(), $this->lama->mulai_genap->copy()->subDay()->toDateString()], $this->lama->rentang('ganjil'));
    }

    public function test_master_hanya_satu_tahun_aktif_dan_nama_kelas_unik_per_tahun(): void
    {
        $this->actingAs($this->admin)->put('/admin/tahun/'.$this->baru->id, [
            'nama' => '2099/2100', 'mulai' => '2099-07-01', 'mulai_genap' => '2100-01-01', 'selesai' => '2100-06-30', 'aktif' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame([$this->baru->id], TahunAjaran::where('aktif', true)->pluck('id')->all());

        $this->actingAs($this->admin)->post('/admin/kelas', ['nama' => 'X TKJ 1', 'tahun_ajaran_id' => $this->lama->id])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin/kelas', ['nama' => 'X TKJ 1', 'tahun_ajaran_id' => $this->baru->id])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin/kelas', ['nama' => 'X TKJ 1', 'tahun_ajaran_id' => $this->baru->id])->assertSessionHasErrors('nama');
        $this->assertSame(2, Kelas::where('nama', 'X TKJ 1')->count());

        // Format nama tahun ajaran & urutan tanggal divalidasi.
        $this->actingAs($this->admin)->post('/admin/tahun', ['nama' => '2027-2028', 'mulai' => '2027-07-01', 'mulai_genap' => '2027-06-01', 'selesai' => '2028-06-30', 'aktif' => '0'])
            ->assertSessionHasErrors(['nama', 'mulai_genap']);
    }

    public function test_naik_kelas_memindahkan_siswa_meluluskan_xii_dan_mengaktifkan_tahun_baru(): void
    {
        $x = Kelas::create(['nama' => 'X TKJ 1']);
        $xi = Kelas::create(['nama' => 'XI TKJ 1']);
        $xii = Kelas::create(['nama' => 'XII TKJ 1']);
        $khusus = Kelas::create(['nama' => 'Kelas Khusus']);
        $ani = Siswa::create(['nis' => '1', 'nama' => 'Ani', 'kelas_id' => $x->id]);
        $pindah = Siswa::create(['nis' => '2', 'nama' => 'Pindahan', 'kelas_id' => $x->id, 'aktif' => false]);
        $budi = Siswa::create(['nis' => '3', 'nama' => 'Budi', 'kelas_id' => $xi->id]);
        $cici = Siswa::create(['nis' => '4', 'nama' => 'Cici', 'kelas_id' => $xii->id]);
        $dodi = Siswa::create(['nis' => '5', 'nama' => 'Dodi', 'kelas_id' => $khusus->id]);

        $this->actingAs($this->admin)->get('/admin/naik-kelas?tujuan='.$this->baru->id)->assertOk()
            ->assertSeeInOrder(['X TKJ 1', 'XI TKJ 1'])->assertSee('Lulus (nonaktif)')->assertSee('Tidak dipindah');

        $this->actingAs($this->admin)->post('/admin/naik-kelas', ['tujuan' => $this->baru->id])->assertSessionHasErrors('konfirmasi');
        $this->actingAs($this->admin)->post('/admin/naik-kelas', ['tujuan' => $this->baru->id, 'konfirmasi' => 1])->assertRedirect(route('master.index', 'tahun'));

        $kelasBaru = fn ($nama) => Kelas::where('tahun_ajaran_id', $this->baru->id)->where('nama', $nama)->value('id');
        $this->assertSame($kelasBaru('XI TKJ 1'), $ani->fresh()->kelas_id);
        $this->assertSame($kelasBaru('XII TKJ 1'), $budi->fresh()->kelas_id);
        $this->assertSame([$xii->id, 0], [$cici->fresh()->kelas_id, (int) $cici->fresh()->aktif]);
        $this->assertSame($x->id, $pindah->fresh()->kelas_id); // nonaktif tidak ikut naik
        $this->assertSame([$khusus->id, 1], [$dodi->fresh()->kelas_id, (int) $dodi->fresh()->aktif]);
        $this->assertSame($this->baru->id, TahunAjaran::idAktif());

        // Tahun tujuan harus setelah tahun aktif (sekarang tahun lama ada di belakang).
        $this->actingAs($this->admin)->post('/admin/naik-kelas', ['tujuan' => $this->lama->id, 'konfirmasi' => 1])->assertSessionHasErrors('tujuan');
        $this->assertSame('lulus', KenaikanKelasController::tujuan('XII RPL 2')['aksi']);
        $this->assertSame('lewati', KenaikanKelasController::tujuan('Xenon')['aksi']);
        $this->assertSame('XI RPL 2', KenaikanKelasController::tujuan('X RPL 2')['ke']);
    }

    public function test_rekap_kelas_tahun_lalu_tetap_benar_setelah_naik_kelas_dan_absen_hanya_kelas_tahun_aktif(): void
    {
        $mapel = Mapel::create(['nama' => 'KJD']);
        $x = Kelas::create(['nama' => 'X TKJ 1']);
        $ani = Siswa::create(['nis' => '1', 'nama' => 'Ani', 'kelas_id' => $x->id]);
        $tanggal = $this->lama->mulai->copy()->addDays(3);
        $this->travelTo($tanggal);
        $this->actingAs($this->guru)->post('/absensi', ['kelas' => [$x->id], 'mapel_id' => $mapel->id, 'tanggal' => $tanggal->toDateString(), 'jam_dari' => 1, 'jam_sampai' => 1, 'status' => [$ani->id => 'sakit']])
            ->assertSessionHasNoErrors();
        $this->assertSame($x->id, Absensi::first()->detail->first()->kelas_id);

        $this->actingAs($this->admin)->post('/admin/naik-kelas', ['tujuan' => $this->baru->id, 'konfirmasi' => 1]);
        $this->assertNotSame($x->id, $ani->fresh()->kelas_id);

        // Rekap X TKJ 1 tahun lama, semester ganjil: Ani tetap terhitung walau sudah pindah ke XI.
        $q = ['tahun' => $this->lama->id, 'periode' => 'ganjil'];
        $this->actingAs($this->admin)->get('/admin/rekap/kehadiran?'.http_build_query($q + ['kelas' => $x->id]))->assertOk()
            ->assertViewHas('tabel', fn ($t) => $t['baris'] === [[1, '1', 'Ani', 0, 0, 1, 0, 1, 0.0]]);
        $this->actingAs($this->admin)->get('/admin/rekap/kehadiran?'.http_build_query($q))->assertOk()
            ->assertViewHas('tabel', fn ($t) => $t['baris'] === [['X TKJ 1', 1, 0, 0, 1, 0, 1, 0.0]])
            ->assertSee('Semester Ganjil '.$this->lama->nama);

        // Tahun aktif sekarang tahun baru: kelas tahun lama tidak bisa dipakai untuk absen baru.
        $this->actingAs($this->guru)->get('/absensi/baru')->assertOk()->assertDontSee('>X TKJ 1<', false)->assertSee('XI TKJ 1');
        $this->actingAs($this->guru)->post('/absensi', ['kelas' => [$x->id], 'mapel_id' => $mapel->id, 'tanggal' => $tanggal->toDateString(), 'jam_dari' => 1, 'jam_sampai' => 1])
            ->assertSessionHasErrors('kelas.0');
    }
}
