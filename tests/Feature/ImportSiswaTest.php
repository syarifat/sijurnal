<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportSiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'x', 'role' => 'admin']);
    }

    private function upload(string $csv)
    {
        return $this->actingAs($this->admin)->from('/admin/siswa/import')
            ->post('/admin/siswa/import', ['file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv)]);
    }

    public function test_import_menambah_memperbarui_membuat_kelas_dan_melaporkan_baris_gagal(): void
    {
        $lama = Kelas::create(['nama' => 'X TKJ 1']);
        Siswa::create(['nis' => '100', 'nama' => 'Nama Lama', 'kelas_id' => $lama->id]);

        $res = $this->upload("NIS,Nama,Jenis Kelamin,Kelas\n100,Nama Baru,L,XI TKJ 1\n101,Siti,Perempuan,X TKJ 1\n,Tanpa NIS,L,X TKJ 1\n");

        $res->assertRedirect('/admin/siswa/import');
        $hasil = session('hasil');
        $this->assertSame([1, 1, ['XI TKJ 1']], [$hasil['ditambah'], $hasil['diperbarui'], $hasil['kelasBaru']]);
        $this->assertSame(4, $hasil['gagal'][0]['baris']);
        $this->assertSame('XI TKJ 1', Siswa::where('nis', '100')->first()->kelas->nama);
        $this->assertSame('P', Siswa::where('nis', '101')->first()->jenis_kelamin);
    }

    public function test_csv_titik_koma_dan_import_ulang_tidak_dobel(): void
    {
        $csv = "nis;nama;jk;kelas\n200;Andi;L;X RPL 1\n";
        $this->upload($csv);
        $this->upload($csv);

        $this->assertSame(1, Siswa::count());
        $this->assertSame(1, session('hasil')['sama']);
    }

    public function test_template_bisa_diunduh_dan_guru_tidak_boleh_import(): void
    {
        $this->actingAs($this->admin)->get('/admin/siswa/import/template')->assertOk()->assertDownload('template-import-siswa.xlsx');

        $guru = User::create(['name' => 'G', 'username' => 'g', 'password' => 'x', 'role' => 'guru']);
        $this->actingAs($guru)->post('/admin/siswa/import')->assertForbidden();
    }
}
