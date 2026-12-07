<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AlatAjar;
use App\Models\AlatAjarUpload;
use App\Models\AbsensiSiswa;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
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
            // Dihitung dari kelas saat absen (bukan kelas siswa sekarang), jadi kelas tahun lalu tetap benar.
            $hitung = $this->hitungStatus('absensi_siswa.siswa_id', $periode, fn ($q) => $q->where('absensi_siswa.kelas_id', $kelas->id));
            // Anggota aktif kelas ini + siapa pun yang punya absen di kelas ini pada periode (pindahan, nonaktif, sudah naik kelas).
            $siswa = Siswa::where(fn ($q) => $q->where('kelas_id', $kelas->id)->where('aktif', true))
                ->orWhereIn('id', array_keys($hitung))->orderBy('nama')->get();
            $baris = $siswa->values()->map(fn ($s, $i) => [$i + 1, $s->nis, $s->nama, ...$this->kolomStatus($hitung[$s->id] ?? [])]);
            $tabel = [
                'judul' => "Rekap Kehadiran {$kelas->nama}",
                'kolom' => ['No', 'NIS', 'Nama', 'Hadir', 'Izin', 'Sakit', 'Alpa', 'Total', '% Hadir'],
                'baris' => $baris->all(),
                'kembali' => route('rekap.kehadiran', collect($f)->except('kelas')->filter()->all()),
            ];
        } else {
            $kelasList = Kelas::where('tahun_ajaran_id', $f['tahun'])->orderBy('nama')->get();
            $hitung = $this->hitungStatus('absensi_siswa.kelas_id', $periode);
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
            'kelasList' => Kelas::where('tahun_ajaran_id', $f['tahun'])->orderBy('nama')->pluck('nama', 'id'),
            'mapelList' => Mapel::orderBy('nama')->pluck('nama', 'id'),
        ]);
    }

    public function jurnal(Request $request)
    {
        $f = $this->filter($request, ['guru' => 'nullable|integer|exists:users,id']);
        $periode = $this->periode($f);

        if ($f['guru']) {
            $guru = User::where('role', 'guru')->findOrFail($f['guru']);
            $sesi = Absensi::with(['mapel', 'kelas', 'jurnal'])->where('guru_id', $guru->id)
                ->tap($periode)->orderBy('tanggal')->orderBy('jam_dari')->get();

            $tabel = [
                'judul' => "Jurnal Mengajar {$guru->name}",
                'kolom' => ['Tanggal', 'Jam', 'Kelas', 'Mapel', 'Materi', 'Kegiatan', 'Catatan'],
                'baris' => $sesi->map(fn ($a) => [
                    $a->tanggal->format('d/m/Y'),
                    $a->jam_dari === $a->jam_sampai ? (string) $a->jam_dari : "{$a->jam_dari}-{$a->jam_sampai}",
                    $a->kelas->pluck('nama')->join(', '),
                    $a->mapel->nama,
                    $a->jurnal?->materi ?? '(jurnal belum diisi)',
                    $a->jurnal?->kegiatan ?? '',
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

    /** Kelengkapan upload alat ajar per guru pada satu tahun ajaran; klik guru untuk detail dan unduh file. */
    public function alatAjar(Request $request)
    {
        $f = $this->filter($request, ['guru' => 'nullable|integer|exists:users,id']);
        $alatList = AlatAjar::where('tahun_ajaran_id', $f['tahun'])->orderBy('id')->get();
        $upload = AlatAjarUpload::whereIn('alat_ajar_id', $alatList->pluck('id'))->get()->groupBy('guru_id');

        if ($f['guru']) {
            $guru = User::where('role', 'guru')->findOrFail($f['guru']);
            $milik = ($upload[$guru->id] ?? collect())->keyBy('alat_ajar_id');
            $tabel = [
                'judul' => "Alat Ajar {$guru->name}",
                'kolom' => ['Alat Ajar', 'Berlaku', 'Batas', 'Status', 'File', 'Diupload'],
                'baris' => $alatList->map(fn ($a) => [
                    $a->nama,
                    AlatAjar::BERLAKU[$a->berlaku] ?? $a->berlaku,
                    $a->batas?->format('d/m/Y') ?? '',
                    isset($milik[$a->id]) ? 'Sudah' : 'Belum',
                    $milik[$a->id]->nama_file ?? '',
                    isset($milik[$a->id]) ? $milik[$a->id]->updated_at->format('d/m/Y H:i') : '',
                ])->all(),
                // Hanya baris yang sudah diupload yang punya tautan unduh.
                'tautan' => $alatList->values()->filter(fn ($a) => isset($milik[$a->id]))->map(fn ($a) => route('alat-ajar.unduh', $milik[$a->id]))->all(),
                'petunjuk' => 'Klik nama alat ajar untuk mengunduh file.',
                'kembali' => route('rekap.alat-ajar', collect($f)->only('tahun')->filter()->all()),
            ];
        } else {
            $guruList = User::where('role', 'guru')->orderBy('name')->get();
            $tabel = [
                'judul' => 'Rekap Alat Ajar per Guru',
                'kolom' => ['Guru', 'Terupload', 'Belum', '% Lengkap', 'Belum Diupload'],
                'baris' => $guruList->map(function ($g) use ($upload, $alatList) {
                    $sudah = ($upload[$g->id] ?? collect())->pluck('alat_ajar_id');
                    $belum = $alatList->whereNotIn('id', $sudah)->pluck('nama');

                    return [$g->name, $sudah->count(), $belum->count(), $alatList->count() ? round($sudah->count() / $alatList->count() * 100, 1) : 0, $belum->join(', ')];
                })->all(),
                'tautan' => $guruList->map(fn ($g) => route('rekap.alat-ajar', ['guru' => $g->id, 'tahun' => $f['tahun']]))->all(),
                'petunjuk' => $alatList->isEmpty() ? 'Belum ada alat ajar untuk tahun ajaran ini. Tambahkan di Master Data → Alat Ajar.' : 'Klik nama guru untuk melihat dan mengunduh filenya.',
            ];
        }

        $tabel['subjudul'] = 'Tahun Ajaran '.(TahunAjaran::find($f['tahun'])?->nama ?? '—').' · '.$alatList->count().' alat ajar';

        return $this->kirim($request, $tabel, $f, 'alat', [
            'guruList' => User::where('role', 'guru')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Filter tahun ajaran (default aktif) + periode: semester ganjil/genap/setahun dari tanggal tahun ajaran,
     * atau tanggal bebas (default awal bulan ini s.d. hari ini) + filter tambahan.
     */
    private function filter(Request $request, array $rules): array
    {
        $f = $request->validate($rules + [
            'tahun' => 'nullable|integer|exists:tahun_ajaran,id',
            'periode' => 'nullable|in:ganjil,genap,setahun',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ], [], ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir']);

        $ta = isset($f['tahun']) ? TahunAjaran::find($f['tahun']) : TahunAjaran::aktif();
        [$dari, $sampai] = ($f['periode'] ?? null) && $ta
            ? $ta->rentang($f['periode'])
            : [$f['dari'] ?? today()->startOfMonth()->toDateString(), $f['sampai'] ?? today()->toDateString()];

        return array_merge(array_fill_keys(array_keys($rules), null), $f, [
            'tahun' => $ta?->id,
            'periode' => $ta ? ($f['periode'] ?? null) : null,
            'dari' => $dari,
            'sampai' => $sampai,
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
        $tanggal = Carbon::parse($f['dari'])->translatedFormat('d M Y').' – '.Carbon::parse($f['sampai'])->translatedFormat('d M Y');
        if (! $f['periode']) {
            return $tanggal;
        }
        $ta = TahunAjaran::find($f['tahun'])->nama;

        return ($f['periode'] === 'setahun' ? "Tahun Ajaran {$ta}" : 'Semester '.TahunAjaran::SEMESTER[$f['periode']]." {$ta}")." ({$tanggal})";
    }

    private function kirim(Request $request, array $tabel, array $f, string $jenis, array $opsi)
    {
        return match ($request->query('format')) {
            'xlsx' => $this->excel($tabel, $f),
            'cetak' => view('rekap.cetak', compact('tabel')),
            default => view('rekap.index', compact('tabel', 'f', 'jenis') + $opsi + ['tahunList' => TahunAjaran::opsi()]),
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
