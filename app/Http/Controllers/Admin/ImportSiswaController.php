<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelReader;
use Spatie\SimpleExcel\SimpleExcelWriter;

/**
 * Import siswa dari .xlsx/.csv. Kolom: NIS, Nama, Jenis Kelamin (L/P), Kelas.
 * NIS yang sudah ada diperbarui (sekalian untuk pindah/naik kelas), kelas yang belum ada dibuat otomatis.
 */
class ImportSiswaController extends Controller
{
    private const MAKS_BARIS = 5000;

    public function create()
    {
        return view('master.import-siswa');
    }

    public function template()
    {
        $path = sys_get_temp_dir().'/'.Str::uuid().'.xlsx';
        SimpleExcelWriter::create($path)
            ->addHeader(['NIS', 'Nama', 'Jenis Kelamin', 'Kelas'])
            ->addRow(['24001', 'Ahmad Fauzi', 'L', 'X TKJ 1'])
            ->addRow(['24002', 'Siti Rahma', 'P', 'X TKJ 1'])
            ->close();

        return response()->download($path, 'template-import-siswa.xlsx')->deleteFileAfterSend();
    }

    public function store(Request $request)
    {
        $file = $request->validate(['file' => 'required|file|extensions:xlsx,csv|max:5120'], [], ['file' => 'file'])['file'];

        $type = strtolower($file->getClientOriginalExtension());

        try {
            $reader = SimpleExcelReader::create($file->getRealPath(), $type);
            // Excel dengan setelan Indonesia menyimpan CSV dengan pemisah titik koma.
            if ($type === 'csv' && substr_count($baris1 = (string) fgets(fopen($file->getRealPath(), 'r')), ';') > substr_count($baris1, ',')) {
                $reader->useDelimiter(';');
            }
            $rows = $reader
                ->formatHeadersUsing(fn ($h) => Str::of((string) $h)->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString())
                ->trimValues()
                ->getRows()
                ->take(self::MAKS_BARIS + 1)
                ->collect() // baca sekarang (bukan lazy) supaya error file tertangkap di sini
                ->values();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'File tidak bisa dibaca. Pastikan formatnya .xlsx atau .csv dan tidak rusak.');
        }

        if ($rows->isEmpty()) {
            return back()->with('error', 'File kosong atau baris judul (NIS, Nama, Jenis Kelamin, Kelas) tidak ditemukan.');
        }
        if ($rows->count() > self::MAKS_BARIS) {
            return back()->with('error', 'Maksimal '.self::MAKS_BARIS.' baris per file. Pecah file menjadi beberapa bagian.');
        }

        $hasil = ['ditambah' => 0, 'diperbarui' => 0, 'sama' => 0, 'kelasBaru' => [], 'gagal' => []];
        $kelasId = Kelas::aktif()->pluck('id', 'nama')->all(); // kelas baru otomatis masuk tahun ajaran aktif

        DB::transaction(function () use ($rows, &$hasil, &$kelasId) {
            foreach ($rows as $i => $row) {
                $data = self::baris($row);
                $v = Validator::make($data, [
                    'nis' => 'required|string|max:30',
                    'nama' => 'required|string|max:255',
                    'kelas' => 'required|string|max:50',
                ], [], ['nis' => 'NIS', 'nama' => 'Nama', 'kelas' => 'Kelas']);

                if ($v->fails()) {
                    $hasil['gagal'][] = ['baris' => $i + 2, 'pesan' => $v->errors()->first()];

                    continue;
                }

                if (! isset($kelasId[$data['kelas']])) {
                    $kelasId[$data['kelas']] = Kelas::create(['nama' => $data['kelas']])->id;
                    $hasil['kelasBaru'][] = $data['kelas'];
                }

                $siswa = Siswa::updateOrCreate(['nis' => $data['nis']], [
                    'nama' => $data['nama'],
                    'jenis_kelamin' => $data['jk'],
                    'kelas_id' => $kelasId[$data['kelas']],
                ]);

                $hasil[$siswa->wasRecentlyCreated ? 'ditambah' : ($siswa->wasChanged() ? 'diperbarui' : 'sama')]++;
            }
        });

        return back()->with('hasil', $hasil);
    }

    /** Ambil nilai dari baris Excel; terima variasi judul kolom (JK, L/P, Jenis Kelamin). */
    public static function baris(array $row): array
    {
        $nis = $row['nis'] ?? null;
        // Excel sering menyimpan NIS sebagai angka (24001.0); jadikan teks tanpa desimal.
        if (is_float($nis) && floor($nis) === $nis) {
            $nis = (string) (int) $nis;
        }
        $jk = strtoupper(substr((string) ($row['jenis_kelamin'] ?? $row['jk'] ?? $row['l_p'] ?? ''), 0, 1));

        return [
            'nis' => $nis === null || $nis === '' ? null : (string) $nis,
            'nama' => ($row['nama'] ?? '') === '' ? null : (string) $row['nama'],
            'jk' => in_array($jk, ['L', 'P']) ? $jk : null,
            'kelas' => ($row['kelas'] ?? '') === '' ? null : preg_replace('/\s+/', ' ', (string) $row['kelas']),
        ];
    }
}
