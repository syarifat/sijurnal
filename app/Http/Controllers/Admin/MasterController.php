<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlatAjar;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/**
 * CRUD semua master data dari satu konfigurasi, supaya tampilan dan perilaku seragam.
 * Field: label, type (text|number|time|date|password|select), rules ({id} = id baris saat edit, {kolom} = nilai kolom itu dari form),
 * options (array, atau model: pakai Model::opsi() bila ada, kalau tidak kolom nama), default (nilai awal saat tambah; boleh callable).
 * Resource: order ('-kolom' = menurun), filter (kolom select untuk saring daftar), filter_default (callable).
 */
class MasterController extends Controller
{
    public const RESOURCES = [
        'siswa' => [
            'title' => 'Data Siswa', 'model' => Siswa::class, 'order' => 'nama', 'filter' => 'kelas_id',
            'fields' => [
                'nis' => ['label' => 'NIS', 'rules' => 'required|string|max:30|unique:siswa,nis,{id}'],
                'nama' => ['label' => 'Nama Siswa', 'rules' => 'required|string|max:255'],
                'jenis_kelamin' => ['label' => 'L/P', 'type' => 'select', 'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan'], 'rules' => 'nullable|in:L,P'],
                'kelas_id' => ['label' => 'Kelas', 'type' => 'select', 'options' => Kelas::class, 'rules' => 'required|exists:kelas,id'],
                'aktif' => ['label' => 'Status', 'type' => 'select', 'options' => [1 => 'Aktif', 0 => 'Nonaktif'], 'default' => 1, 'rules' => 'required|boolean', 'hint' => 'Nonaktifkan siswa yang lulus/pindah agar tidak muncul di daftar absen. Riwayat absennya tetap tersimpan.'],
            ],
        ],
        'kelas' => [
            'title' => 'Data Kelas', 'model' => Kelas::class, 'order' => 'nama', 'filter' => 'tahun_ajaran_id', 'filter_default' => [TahunAjaran::class, 'idAktif'],
            'fields' => [
                'nama' => ['label' => 'Nama Kelas', 'rules' => 'required|string|max:50|unique:kelas,nama,{id},id,tahun_ajaran_id,{tahun_ajaran_id}', 'hint' => 'Contoh: X TKJ 1'],
                'tahun_ajaran_id' => ['label' => 'Tahun Ajaran', 'type' => 'select', 'options' => TahunAjaran::class, 'default' => [TahunAjaran::class, 'idAktif'], 'rules' => 'required|exists:tahun_ajaran,id'],
            ],
        ],
        'tahun' => [
            'title' => 'Tahun Ajaran', 'model' => TahunAjaran::class, 'order' => '-mulai',
            'fields' => [
                'nama' => ['label' => 'Tahun Ajaran', 'rules' => 'required|regex:/^\d{4}\/\d{4}$/|unique:tahun_ajaran,nama,{id}', 'hint' => 'Contoh: 2027/2028'],
                'mulai' => ['label' => 'Mulai Semester Ganjil', 'type' => 'date', 'rules' => 'required|date'],
                'mulai_genap' => ['label' => 'Mulai Semester Genap', 'type' => 'date', 'rules' => 'required|date|after:mulai'],
                'selesai' => ['label' => 'Selesai', 'type' => 'date', 'rules' => 'required|date|after:mulai_genap'],
                'aktif' => ['label' => 'Status', 'type' => 'select', 'options' => [1 => 'Aktif', 0 => 'Tidak aktif'], 'default' => 0, 'rules' => 'required|boolean',
                    'hint' => 'Hanya satu tahun ajaran aktif: kelas, isi absensi, dan import siswa memakai tahun aktif. Pindah ke tahun baru lewat tombol Naikkan Kelas.'],
            ],
        ],
        'guru' => [
            'title' => 'Data Guru', 'model' => User::class, 'order' => 'name', 'scope' => ['role' => 'guru'],
            'fields' => [
                'name' => ['label' => 'Nama Guru', 'rules' => 'required|string|max:255'],
                'username' => ['label' => 'Username / NIP', 'rules' => 'required|string|max:50|alpha_dash|unique:users,username,{id}'],
                'password' => ['label' => 'Password', 'type' => 'password', 'rules' => 'required|string|min:6', 'hint' => 'Kosongkan saat edit bila tidak diganti.'],
            ],
        ],
        'mapel' => [
            'title' => 'Data Mapel', 'model' => Mapel::class, 'order' => 'nama',
            'fields' => [
                'kode' => ['label' => 'Kode', 'rules' => 'nullable|string|max:20'],
                'nama' => ['label' => 'Nama Mata Pelajaran', 'rules' => 'required|string|max:255'],
            ],
        ],
        'jam' => [
            'title' => 'Jam Pelajaran', 'model' => JamPelajaran::class, 'order' => 'jam_ke',
            'fields' => [
                'jam_ke' => ['label' => 'Jam ke-', 'type' => 'number', 'rules' => 'required|integer|min:1|max:20|unique:jam_pelajaran,jam_ke,{id}'],
                'mulai' => ['label' => 'Mulai', 'type' => 'time', 'rules' => 'required|date_format:H:i'],
                'selesai' => ['label' => 'Selesai', 'type' => 'time', 'rules' => 'required|date_format:H:i|after:mulai'],
            ],
        ],
        'alat' => [
            'title' => 'Alat Ajar', 'model' => AlatAjar::class, 'order' => 'id', 'filter' => 'tahun_ajaran_id', 'filter_default' => [TahunAjaran::class, 'idAktif'],
            'fields' => [
                'nama' => ['label' => 'Nama Alat Ajar', 'rules' => 'required|string|max:255|unique:alat_ajar,nama,{id},id,tahun_ajaran_id,{tahun_ajaran_id}', 'hint' => 'Contoh: Kisi-kisi Materi Pertemuan 1–14'],
                'keterangan' => ['label' => 'Keterangan', 'rules' => 'nullable|string|max:500', 'hint' => 'Petunjuk untuk guru, mis. format atau isi yang diminta.'],
                'berlaku' => ['label' => 'Berlaku', 'type' => 'select', 'options' => AlatAjar::BERLAKU, 'default' => 'setahun', 'rules' => 'required|in:setahun,ganjil,genap'],
                'batas' => ['label' => 'Batas Upload', 'type' => 'date', 'rules' => 'nullable|date'],
                'tahun_ajaran_id' => ['label' => 'Tahun Ajaran', 'type' => 'select', 'options' => TahunAjaran::class, 'default' => [TahunAjaran::class, 'idAktif'], 'rules' => 'required|exists:tahun_ajaran,id'],
            ],
        ],
    ];

    public function index(Request $request, string $resource)
    {
        $cfg = $this->config($resource);
        $q = $request->string('q')->trim()->toString();
        $textFields = array_keys(array_filter($cfg['fields'], fn ($f) => ($f['type'] ?? 'text') === 'text'));
        // Tanpa ?filter pakai filter_default (mis. kelas tahun ajaran aktif); ?filter= kosong berarti semua.
        $filter = isset($cfg['filter']) ? ($request->has('filter') ? $request->input('filter') : (isset($cfg['filter_default']) ? ($cfg['filter_default'])() : null)) : null;

        $rows = $this->query($cfg)
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($textFields, $q) {
                foreach ($textFields as $f) {
                    $w->orWhere($f, 'like', "%{$q}%");
                }
            }))
            ->when(filled($filter), fn ($query) => $query->where($cfg['filter'], (int) $filter))
            ->orderBy(ltrim($cfg['order'], '-'), str_starts_with($cfg['order'], '-') ? 'desc' : 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('master.index', compact('resource', 'cfg', 'rows', 'q', 'filter'));
    }

    public function create(string $resource)
    {
        $cfg = $this->config($resource);

        return view('master.form', ['resource' => $resource, 'cfg' => $cfg, 'row' => null]);
    }

    public function store(Request $request, string $resource)
    {
        $cfg = $this->config($resource);
        $this->query($cfg)->create($this->validated($request, $cfg) + ($cfg['scope'] ?? []));

        return redirect()->route('master.index', $resource)->with('success', 'Data berhasil ditambahkan.');
    }

    public function edit(string $resource, int $id)
    {
        $cfg = $this->config($resource);

        return view('master.form', ['resource' => $resource, 'cfg' => $cfg, 'row' => $this->query($cfg)->findOrFail($id)]);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $cfg = $this->config($resource);
        $row = $this->query($cfg)->findOrFail($id);
        $row->update($this->validated($request, $cfg, $id));

        return redirect()->route('master.index', $resource)->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(string $resource, int $id)
    {
        $cfg = $this->config($resource);

        try {
            $this->query($cfg)->findOrFail($id)->delete();
        } catch (QueryException) {
            return back()->with('error', 'Data tidak bisa dihapus karena masih dipakai di data lain (siswa/absensi).');
        }

        return back()->with('success', 'Data berhasil dihapus.');
    }

    /** Opsi select: array apa adanya, atau model dipetakan id => nama. */
    public static function options(array $field): array
    {
        return match (true) {
            is_array($field['options']) => $field['options'],
            method_exists($field['options'], 'opsi') => $field['options']::opsi(),
            default => $field['options']::orderBy('nama')->pluck('nama', 'id')->all(),
        };
    }

    private function config(string $resource): array
    {
        return self::RESOURCES[$resource];
    }

    private function query(array $cfg)
    {
        return $cfg['model']::query()->where($cfg['scope'] ?? []);
    }

    private function validated(Request $request, array $cfg, ?int $id = null): array
    {
        $rules = [];
        $labels = [];
        foreach ($cfg['fields'] as $name => $f) {
            // {id} = baris yang diedit; {kolom} = nilai kolom lain dari form (selalu angka, aman disisipkan ke aturan).
            $rule = preg_replace_callback('/\{([a-z_]+)\}/', fn ($m) => $m[1] === 'id' ? (string) ($id ?? 'NULL') : (string) $request->integer($m[1]), $f['rules']);
            if ($id && ($f['type'] ?? null) === 'password') {
                $rule = str_replace('required', 'nullable', $rule);
            }
            $rules[$name] = $rule;
            $labels[$name] = $f['label'];
        }

        $data = $request->validate($rules, [], $labels);

        // Password kosong saat edit = tidak diganti.
        return array_filter($data, fn ($v, $k) => ! (($cfg['fields'][$k]['type'] ?? null) === 'password' && blank($v)), ARRAY_FILTER_USE_BOTH);
    }
}
