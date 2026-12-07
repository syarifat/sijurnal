<?php

namespace Tests\Feature;

use App\Models\AlatAjar;
use App\Models\AlatAjarUpload;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlatAjarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private User $guruLain;

    private TahunAjaran $ta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
        $this->guru = User::create(['name' => 'Ani', 'username' => 'ani', 'password' => 'x', 'role' => 'guru']);
        $this->guruLain = User::create(['name' => 'Budi', 'username' => 'budi', 'password' => 'x', 'role' => 'guru']);
        $this->ta = TahunAjaran::firstOrFail();
    }

    /** Jalankan 3 langkah upload seperti browser: minta URL, taruh file di key itu, simpan. */
    private function upload(User $guru, AlatAjar $alat, string $nama = 'kisi.pdf', string $isi = 'isi')
    {
        $key = $this->actingAs($guru)->postJson(route('alat-ajar.url', $alat), ['nama_file' => $nama, 'ukuran' => strlen($isi)])
            ->assertOk()->json('key');
        Storage::disk('local')->put($key, $isi);
        $this->actingAs($guru)->postJson(route('alat-ajar.simpan', $alat), ['key' => $key, 'nama_file' => $nama])->assertOk();

        return $key;
    }

    public function test_guru_upload_lalu_ganti_file_lama_terhapus(): void
    {
        $alat = AlatAjar::create(['nama' => 'Kisi-kisi', 'berlaku' => 'ganjil']);
        $this->assertSame($this->ta->id, $alat->tahun_ajaran_id);
        $this->actingAs($this->guru)->get('/alat-ajar')->assertOk()->assertSee('Kisi-kisi')->assertSee('Belum diupload');

        $lama = $this->upload($this->guru, $alat);
        $this->assertStringStartsWith("alat-ajar/{$this->ta->id}/{$alat->id}/{$this->guru->id}/", $lama);
        $this->actingAs($this->guru)->get('/alat-ajar')->assertSee('Sudah diupload')->assertSee('kisi.pdf');

        $baru = $this->upload($this->guru, $alat, 'kisi-revisi.docx', 'isi baru');
        Storage::disk('local')->assertMissing($lama);
        Storage::disk('local')->assertExists($baru);
        $u = AlatAjarUpload::sole();
        $this->assertSame(['kisi-revisi.docx', 8], [$u->nama_file, (int) $u->ukuran]);
    }

    public function test_upload_ditolak_untuk_key_guru_lain_file_terlarang_dan_tahun_tidak_aktif(): void
    {
        $alat = AlatAjar::create(['nama' => 'Kisi-kisi']);
        $keyBudi = $this->actingAs($this->guruLain)->postJson(route('alat-ajar.url', $alat), ['nama_file' => 'a.pdf', 'ukuran' => 3])->json('key');
        Storage::disk('local')->put($keyBudi, 'abc');
        $this->actingAs($this->guru)->postJson(route('alat-ajar.simpan', $alat), ['key' => $keyBudi, 'nama_file' => 'a.pdf'])->assertJsonValidationErrors('key');
        $this->actingAs($this->guruLain)->postJson(route('alat-ajar.simpan', $alat), ['key' => str_replace('.pdf', '.pdx', $keyBudi), 'nama_file' => 'a.pdf'])->assertJsonValidationErrors('key');

        $this->actingAs($this->guru)->postJson(route('alat-ajar.url', $alat), ['nama_file' => 'virus.exe', 'ukuran' => 3])->assertJsonValidationErrors('nama_file');
        $this->actingAs($this->guru)->postJson(route('alat-ajar.url', $alat), ['nama_file' => 'besar.pdf', 'ukuran' => AlatAjar::MAKS_MB * 1048576 + 1])->assertJsonValidationErrors('ukuran');

        // File belum sampai di penyimpanan → tidak dicatat.
        $key = $this->actingAs($this->guru)->postJson(route('alat-ajar.url', $alat), ['nama_file' => 'a.pdf', 'ukuran' => 3])->json('key');
        $this->actingAs($this->guru)->postJson(route('alat-ajar.simpan', $alat), ['key' => $key, 'nama_file' => 'a.pdf'])->assertStatus(422);
        $this->assertSame(0, AlatAjarUpload::count());

        $lalu = TahunAjaran::create(['nama' => '2000/2001', 'mulai' => '2000-07-01', 'mulai_genap' => '2001-01-01', 'selesai' => '2001-06-30']);
        $alatLama = AlatAjar::create(['nama' => 'Kisi-kisi', 'tahun_ajaran_id' => $lalu->id]);
        $this->actingAs($this->guru)->postJson(route('alat-ajar.url', $alatLama), ['nama_file' => 'a.pdf', 'ukuran' => 3])->assertForbidden();
        $this->actingAs($this->admin)->postJson(route('alat-ajar.url', $alat), ['nama_file' => 'a.pdf', 'ukuran' => 3])->assertForbidden();
    }

    public function test_unduh_hanya_pemilik_atau_admin_dan_rekap_menunjukkan_yang_belum(): void
    {
        $kisi = AlatAjar::create(['nama' => 'Kisi-kisi']);
        AlatAjar::create(['nama' => 'Soal UTS']);
        $this->upload($this->guru, $kisi);
        $u = AlatAjarUpload::sole();

        $this->actingAs($this->guru)->get(route('alat-ajar.unduh', $u))->assertRedirect();
        $this->actingAs($this->admin)->get(route('alat-ajar.unduh', $u))->assertRedirect();
        $this->actingAs($this->guruLain)->get(route('alat-ajar.unduh', $u))->assertForbidden();

        $this->actingAs($this->admin)->get('/admin/rekap/alat-ajar')->assertOk()
            ->assertViewHas('tabel', fn ($t) => $t['baris'] === [['Ani', 1, 1, 50.0, 'Soal UTS'], ['Budi', 0, 2, 0.0, 'Kisi-kisi, Soal UTS']]);
        $this->actingAs($this->admin)->get('/admin/rekap/alat-ajar?guru='.$this->guru->id)->assertOk()
            ->assertViewHas('tabel', fn ($t) => array_column($t['baris'], 3) === ['Sudah', 'Belum'] && array_keys($t['tautan']) === [0]);
        $this->actingAs($this->admin)->get('/admin/rekap/alat-ajar?format=xlsx')->assertOk();
    }

    public function test_admin_kelola_alat_ajar_dan_salin_dari_tahun_lalu(): void
    {
        $this->actingAs($this->admin)->post('/admin/alat', ['nama' => 'Soal UAS', 'berlaku' => 'genap', 'tahun_ajaran_id' => $this->ta->id])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin/alat', ['nama' => 'Soal UAS', 'berlaku' => 'genap', 'tahun_ajaran_id' => $this->ta->id])->assertSessionHasErrors('nama');
        $this->actingAs($this->admin)->post('/admin/alat/salin')->assertSessionHas('error');

        // Tahun lalu punya 2 alat ajar; "Soal UAS" sudah ada di tahun aktif jadi dilewati.
        $lalu = TahunAjaran::create(['nama' => '2000/2001', 'mulai' => $this->ta->mulai->copy()->subYear(), 'mulai_genap' => $this->ta->mulai_genap->copy()->subYear(), 'selesai' => $this->ta->selesai->copy()->subYear()]);
        AlatAjar::create(['tahun_ajaran_id' => $lalu->id, 'nama' => 'Kisi-kisi', 'keterangan' => 'Pertemuan 1-14', 'berlaku' => 'ganjil', 'batas' => $lalu->mulai->copy()->addMonth()]);
        AlatAjar::create(['tahun_ajaran_id' => $lalu->id, 'nama' => 'Soal UAS', 'berlaku' => 'genap']);
        $this->actingAs($this->admin)->post('/admin/alat/salin')->assertRedirect('/admin/alat')->assertSessionHas('success', "1 alat ajar disalin dari 2000/2001 ke {$this->ta->nama}.");

        $kisi = AlatAjar::where('tahun_ajaran_id', $this->ta->id)->where('nama', 'Kisi-kisi')->sole();
        $this->assertSame(['Pertemuan 1-14', 'ganjil', $this->ta->mulai->copy()->addMonth()->toDateString()], [$kisi->keterangan, $kisi->berlaku, $kisi->batas->toDateString()]);
        $this->actingAs($this->admin)->get('/admin/alat')->assertOk()->assertSee('Kisi-kisi')->assertSee('Salin dari Tahun Lalu');
    }
}
