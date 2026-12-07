<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pindah ke tahun ajaran baru: siswa aktif X → XI, XI → XII (kelas dibuat di tahun tujuan dengan nama sama),
 * XII → lulus (nonaktif), lalu tahun tujuan dijadikan aktif. Siswa baru kelas X masuk lewat Import Excel.
 */
class KenaikanKelasController extends Controller
{
    public function create(Request $request)
    {
        $asal = TahunAjaran::aktif();
        $tujuanList = $asal ? TahunAjaran::where('mulai', '>', $asal->mulai)->orderBy('mulai')->pluck('nama', 'id') : collect();
        $tujuan = $tujuanList->has($request->integer('tujuan')) ? TahunAjaran::find($request->integer('tujuan')) : null;

        return view('master.naik-kelas', [
            'asal' => $asal,
            'tujuanList' => $tujuanList,
            'tujuan' => $tujuan,
            'rencana' => $tujuan ? $this->rencana($asal) : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $asal = TahunAjaran::aktif();
        $data = $request->validate([
            'tujuan' => ['required', 'integer', fn ($attr, $v, $fail) => TahunAjaran::whereKey($v)->where('mulai', '>', $asal?->mulai)->exists() ?: $fail('Tahun ajaran tujuan harus setelah tahun ajaran aktif.')],
            'konfirmasi' => 'accepted',
        ], ['konfirmasi.accepted' => 'Centang konfirmasi terlebih dahulu.']);
        $tujuan = TahunAjaran::findOrFail($data['tujuan']);
        $rencana = $this->rencana($asal);

        DB::transaction(function () use ($rencana, $tujuan) {
            foreach ($rencana as $r) {
                $siswa = $r['kelas']->siswa()->where('aktif', true);
                match ($r['aksi']) {
                    'naik' => $siswa->update(['kelas_id' => Kelas::firstOrCreate(['tahun_ajaran_id' => $tujuan->id, 'nama' => $r['ke']])->id]),
                    'lulus' => $siswa->update(['aktif' => false]),
                    'lewati' => null,
                };
            }
            $tujuan->update(['aktif' => true]); // tahun asal otomatis jadi tidak aktif
        });

        $naik = $rencana->where('aksi', 'naik')->sum('jumlah');
        $lulus = $rencana->where('aksi', 'lulus')->sum('jumlah');

        return redirect()->route('master.index', 'tahun')
            ->with('success', "Tahun ajaran {$tujuan->nama} sekarang aktif. {$naik} siswa naik kelas, {$lulus} siswa lulus. Siswa baru kelas X bisa dimasukkan lewat Import Excel.");
    }

    /** Per kelas di tahun asal: aksi naik (ke kelas bernama), lulus, atau lewati (nama tidak diawali X/XI/XII). */
    private function rencana(TahunAjaran $asal): Collection
    {
        return Kelas::where('tahun_ajaran_id', $asal->id)
            ->withCount(['siswa as jumlah' => fn ($q) => $q->where('aktif', true)])
            ->orderBy('nama')->get()
            ->map(fn ($k) => ['kelas' => $k, 'jumlah' => $k->jumlah] + self::tujuan($k->nama));
    }

    /** "X TKJ 1" → naik ke "XI TKJ 1"; "XII ..." → lulus; nama lain → lewati. */
    public static function tujuan(string $nama): array
    {
        if (! preg_match('/^(XII|XI|X)(\s.*)$/', $nama, $m)) {
            return ['aksi' => 'lewati', 'ke' => null];
        }

        return $m[1] === 'XII' ? ['aksi' => 'lulus', 'ke' => null] : ['aksi' => 'naik', 'ke' => ($m[1] === 'X' ? 'XI' : 'XII').$m[2]];
    }
}
