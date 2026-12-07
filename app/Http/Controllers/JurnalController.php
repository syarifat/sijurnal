<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Indikator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Jurnal selalu menempel pada satu sesi absensi; tidak bisa dibuat tanpa absensi. */
class JurnalController extends Controller
{
    public function index(Request $request)
    {
        $rows = Absensi::with(['mapel', 'kelas', 'jurnal'])
            ->where('guru_id', $request->user()->id)
            ->when($request->query('status') === 'belum', fn ($q) => $q->doesntHave('jurnal'))
            ->when($request->query('status') === 'sudah', fn ($q) => $q->has('jurnal'))
            ->latest('tanggal')->orderByDesc('jam_dari')
            ->paginate(20)->withQueryString();

        $belum = Absensi::where('guru_id', $request->user()->id)->doesntHave('jurnal')->count();

        return view('jurnal.index', compact('rows', 'belum'));
    }

    public function edit(Request $request, Absensi $absensi)
    {
        abort_unless((int) $absensi->guru_id === $request->user()->id, 403);
        $absensi->load(['mapel', 'kelas', 'jurnal.indikator']);

        return view('jurnal.form', ['absensi' => $absensi, 'jurnal' => $absensi->jurnal, 'indikatorList' => Indikator::orderBy('nama')->get()]);
    }

    public function update(Request $request, Absensi $absensi)
    {
        abort_unless((int) $absensi->guru_id === $request->user()->id, 403);

        $data = $request->validate([
            'materi' => 'required|string|max:5000',
            'kegiatan' => 'nullable|string|max:5000',
            'catatan' => 'nullable|string|max:5000',
            'indikator' => 'array',
            'indikator.*' => 'integer|exists:indikator_alat_ajar,id',
        ], [], ['materi' => 'materi', 'kegiatan' => 'kegiatan pembelajaran']);

        DB::transaction(function () use ($absensi, $data) {
            $jurnal = $absensi->jurnal()->updateOrCreate([], collect($data)->only(['materi', 'kegiatan', 'catatan'])->all());
            $jurnal->indikator()->sync($data['indikator'] ?? []);
        });

        return redirect()->route('jurnal.index')->with('success', 'Jurnal tersimpan.');
    }
}
