<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiSiswa;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelWriter;

/**
 * Rekap untuk admin. Setiap rekap menghasilkan satu tabel (kolom + baris) yang dipakai sama
 * untuk tampilan web, export Excel (?format=xlsx), dan halaman cetak/PDF (?format=cetak).
 */
class RekapController extends Controller
{
    private const STATUS = ['hadir', 'izin', 'sakit', 'alpa'];

    public function kehadiran(Request $request)
    {
        $f = $this->filter($request, [
            'kelas' => 'nullable|integer|exists:kelas,id',
            'mapel' => 'nullable|integer|exists:mapel,id',
        ]);
        $periode = $this->periode($f);
        $mapel = $f['mapel'] ? Mapel::find($f['mapel'])->nama : 'Semua mapel';

        if ($f['kelas']) {
            $kelas = Kelas::findOrFail($f['kelas']);
            $siswa = Siswa::where('kelas_id', $kelas->id)->orderBy('nama')->get();
            $hitung = $this->hitungStatus('absensi_siswa.siswa_id', $periode, fn ($q) => $q->where('siswa.kelas_id', $kelas->id));

            // Siswa nonaktif hanya tampil bila punya absen di periode ini.
            $siswa = $siswa->filter(fn ($s) => $s->aktif || isset($hitung[$s->id]));
            $baris = $siswa->values()->map(fn ($s, $i) => [$i + 1, $s->nis, $s->nama, ...$this->kolomStatus($hitung[$s->id] ?? [])]);
            $tabel = [
                'judul' => "Rekap Kehadiran {$kelas->nama}",
                'kolom' => ['No', 'NIS', 'Nama', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Total', '% Hadir'],
                'baris' => $baris->all(),
                'kembali' => route('rekap.kehadiran', collect($f)->except('kelas')->filter()->all()),
            ];
        } else {
            $kelasList = Kelas::orderBy('nama')->get();
            $hitung = $this->hitungStatus('siswa.kelas_id', $periode);
            $sesi = DB::table('absensi_kelas')->join('absensi', 'absensi.id', '=', 'absensi_kelas.absensi_id')
                ->tap($periode)->selectRaw('absensi_kelas.kelas_id, count(*) as total')->groupBy('absensi_kelas.kelas_id')
                ->pluck('total', 'kelas_id');

            $tabel = [
                'judul' => 'Rekap Kehadiran per Kelas',
                'kolom' => ['Kelas', 'Sesi', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Total', '% Hadir'],
                'baris' => $kelasList->map(fn ($k) => [$k->nama, (int) ($sesi[$k->id] ?? 0), ...$this->kolomStatus($hitung[$k->id] ?? [])])->all(),
                'tautan' => $kelasList->map(fn ($k) => route('rekap.kehadiran', ['kelas' => $k->id] + collect($f)->filter()->all()))->all(),
                'petunjuk' => 'Klik nama kelas untuk melihat rekap per siswa.',
            ];
        }

        $tabel['subjudul'] = $this->labelPeriode($f).' · '.$mapel;

        return $this->kirim($request, $tabel, $f, 'kehadiran', [
            'kelasList' => Kelas::orderBy('nama')->pluck('nama', 'id'),
            'mapelList' => Mapel::orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    public function jurnal(Request $request)
    {
        $f = $this->filter($request, ['guru' => 'nullable|integer|exists:users,id']);
        $periode = $this->periode($f);

        if ($f['guru']) {
            $guru = User::where('role', 'guru')->findOrFail($f['guru']);
            $sesi = Absensi::with(['mapel', 'kelas', 'jurnal.indikator'])->where('guru_id', $guru->id)
                ->tap($periode)->orderBy('tanggal')->orderBy('jam_dari')->get();

            $tabel = [
                'judul' => "Jurnal Mengajar {$guru->name}",
                'kolom' => ['Tanggal', 'Jam', 'Kelas', 'Mapel', 'Materi', 'Kegiatan', 'Alat Ajar', 'Catatan'],
                'baris' => $sesi->map(fn ($a) => [
                    $a->tanggal->format('d/m/Y'),
                    $a->jam_dari === $a->jam_sampai ? (string) $a->jam_dari : "{$a->jam_dari}-{$a->jam_sampai}",
                    $a->kelas->pluck('nama')->join(', '),
                    $a->mapel->nama,
                    $a->jurnal?->materi ?? '(jurnal belum diisi)',
                    $a->jurnal?->kegiatan ?? '',
                    $a->jurnal?->indikator->pluck('nama')->join(', ') ?? '',
                    $a->jurnal?->catatan ?? '',
                ])->all(),
                'tautan' => $sesi->map(fn ($a) => route('absensi.show', $a))->all(),
                'kembali' => route('rekap.jurnal', collect($f)->except('guru')->filter()->all()),
            ];
        } else {
            $guruList = User::where('role', 'guru')->orderBy('name')->withCount([
                'absensi as sesi' => $periode,
                'absensi as terisi' => fn ($q) => $periode($q)->has('jurnal'),
            ])->get();

            $tabel = [
                'judul' => 'Rekap Jurnal per Guru',
                'kolom' => ['Guru', 'Sesi', 'Jurnal Terisi', 'Belum Diisi', '% Terisi'],
                'baris' => $guruList->map(fn ($g) => [$g->name, $g->sesi, $g->terisi, $g->sesi - $g->terisi, $g->sesi ? round($g->terisi / $g->sesi * 100, 1) : 0])->all(),
                'tautan' => $guruList->map(fn ($g) => route('rekap.jurnal', ['guru' => $g->id] + collect($f)->filter()->all()))->all(),
                'petunjuk' => 'Klik nama guru untuk melihat isi jurnalnya.',
            ];
        }

        $tabel['subjudul'] = $this->labelPeriode($f);

        return $this->kirim($request, $tabel, $f, 'jurnal', [
            'guruList' => User::where('role', 'guru')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Filter periode (default: awal bulan ini s.d. hari ini) + filter tambahan. */
    private function filter(Request $request, array $rules): array
    {
        $f = $request->validate($rules + [
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ], [], ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir']);

        return array_merge(array_fill_keys(array_keys($rules), null), $f, [
            'dari' => $f['dari'] ?? today()->startOfMonth()->toDateString(),
            'sampai' => $f['sampai'] ?? today()->toDateString(),
        ]);
    }

    /** Batasi query yang sudah memuat tabel absensi ke periode (dan mapel, bila dipilih). */
    private function periode(array $f): \Closure
    {
        return fn ($q) => $q->whereDate('absensi.tanggal', '>=', $f['dari'])
            ->whereDate('absensi.tanggal', '<=', $f['sampai'])
            ->when($f['mapel'] ?? null, fn ($q, $m) => $q->where('absensi.mapel_id', $m));
    }

    /** Jumlah status per kunci (siswa atau kelas): [kunci => [status => total]]. */
    private function hitungStatus(string $kunci, \Closure $periode, ?\Closure $extra = null): array
    {
        return AbsensiSiswa::query()
            ->join('absensi', 'absensi.id', '=', 'absensi_siswa.absensi_id')
            ->join('siswa', 'siswa.id', '=', 'absensi_siswa.siswa_id')
            ->tap($periode)
            ->when($extra, $extra)
            ->selectRaw("{$kunci} as kunci, absensi_siswa.status, count(*) as total")
            ->groupBy($kunci, 'absensi_siswa.status')
            ->get()
            ->groupBy('kunci')
            ->map(fn ($r) => $r->pluck('total', 'status')->map(fn ($v) => (int) $v)->all())
            ->all();
    }

    /** [hadir, izin, sakit, alpa, total, % hadir] */
    private function kolomStatus(array $hitung): array
    {
        $nilai = array_map(fn ($s) => $hitung[$s] ?? 0, self::STATUS);
        $total = array_sum($nilai);

        return [...$nilai, $total, $total ? round($nilai[0] / $total * 100, 1) : 0];
    }

    private function labelPeriode(array $f): string
    {
        return Carbon::parse($f['dari'])->translatedFormat('d M Y').' – '.Carbon::parse($f['sampai'])->translatedFormat('d M Y');
    }

    private function kirim(Request $request, array $tabel, array $f, string $jenis, array $opsi)
    {
        return match ($request->query('format')) {
            'xlsx' => $this->excel($tabel, $f),
            'cetak' => view('rekap.cetak', compact('tabel')),
            default => view('rekap.index', compact('tabel', 'f', 'jenis') + $opsi),
        };
    }

    private function excel(array $tabel, array $f)
    {
        $path = sys_get_temp_dir().'/'.Str::uuid().'.xlsx';
        SimpleExcelWriter::create($path)
            ->addHeader($tabel['kolom'])
            ->addRows($tabel['baris'])
            ->close();

        $nama = Str::slug($tabel['judul'].' '.$f['dari'].' '.$f['sampai']).'.xlsx';

        return response()->download($path, $nama)->deleteFileAfterSend();
    }
}
