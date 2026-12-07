<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AbsensiSiswa;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $tanggal = $request->date('tanggal') ?? today();

        $sesi = Absensi::with(['guru', 'mapel', 'kelas', 'jurnal'])
            ->whereDate('tanggal', $tanggal)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('guru_id', $user->id))
            ->orderBy('jam_dari')->get();

        $rekap = AbsensiSiswa::whereIn('absensi_id', $sesi->pluck('id'))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $data = compact('tanggal', 'sesi', 'rekap');

        if ($user->isAdmin()) {
            // Peta kelas × jam ke-: isi sel = sesi yang menempati jam itu; lebih dari satu = bentrok.
            $peta = [];
            foreach ($sesi as $s) {
                foreach ($s->kelas as $k) {
                    foreach (range($s->jam_dari, $s->jam_sampai) as $ke) {
                        $peta[$k->id][$ke][] = $s;
                    }
                }
            }
            $data += ['peta' => $peta, 'kelasList' => Kelas::aktif()->orderBy('nama')->get(), 'jamList' => JamPelajaran::orderBy('jam_ke')->get()];

            return view('dashboard.admin', $data);
        }

        $belum = Absensi::where('guru_id', $user->id)->doesntHave('jurnal');
        $data['belumJurnalCount'] = (clone $belum)->count();
        $data['belumJurnal'] = $belum->with(['mapel', 'kelas'])->latest('tanggal')->limit(5)->get();

        return view('dashboard.guru', $data);
    }
}
