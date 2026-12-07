<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AbsensiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $rows = Absensi::with(['guru', 'mapel', 'kelas', 'jurnal'])
            ->withCount([
                'detail as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
                'detail as tidak_hadir_count' => fn ($q) => $q->where('status', '!=', 'hadir'),
            ])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('guru_id', $user->id))
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('tanggal', $request->date('tanggal')))
            ->when($request->filled('kelas'), fn ($q) => $q->whereHas('kelas', fn ($k) => $k->whereKey($request->integer('kelas'))))
            ->latest('tanggal')->orderByDesc('jam_dari')
            ->paginate(20)->withQueryString();

        return view('absensi.index', ['rows' => $rows, 'kelasList' => Kelas::opsi()]);
    }

    /**
     * Tahap 1 (tanpa ?kelas): pilih kelas, mapel, tanggal, jam.
     * Tahap 2 (dengan ?kelas): tampil daftar siswa (default hadir) + peringatan bentrok.
     */
    public function create(Request $request)
    {
        $sesi = null;
        $siswa = collect();
        $bentrok = collect();

        if ($request->has('kelas')) {
            $sesi = $request->validate($this->rulesSesi());
            $siswa = Siswa::with('kelas')->where('aktif', true)->whereIn('kelas_id', $sesi['kelas'])->get()->sortBy(['kelas.nama', 'nama']);
            $bentrok = Absensi::bentrok($sesi['kelas'], $request->user()->id, $sesi['tanggal'], $sesi['jam_dari'], $sesi['jam_sampai']);
        }

        return view('absensi.form', $this->formData() + [
            'absensi' => null,
            'sesi' => $sesi,
            'siswa' => $siswa,
            'status' => [],
            'bentrok' => $bentrok,
        ]);
    }

    public function store(Request $request)
    {
        $sesi = $request->validate($this->rulesSesi() + $this->rulesStatus());
        $guruId = $request->user()->id;

        if ($this->butuhKonfirmasi($request, $sesi, $guruId)) {
            return back()->withInput()->with('error', 'Ada sesi lain di jam yang sama. Periksa peringatan lalu centang konfirmasi jika memang benar.');
        }

        $kelasSiswa = Siswa::where('aktif', true)->whereIn('kelas_id', $sesi['kelas'])->pluck('kelas_id', 'id');

        $absensi = DB::transaction(function () use ($sesi, $guruId, $kelasSiswa) {
            $absensi = Absensi::create(['guru_id' => $guruId] + collect($sesi)->only(['mapel_id', 'tanggal', 'jam_dari', 'jam_sampai'])->all());
            $absensi->kelas()->attach($sesi['kelas']);
            $absensi->detail()->createMany($kelasSiswa->map(fn ($kelasId, $id) => [
                'siswa_id' => $id,
                'kelas_id' => $kelasId, // kelas saat absen, untuk rekap setelah naik kelas
                'status' => $sesi['status'][$id] ?? 'hadir',
                'keterangan' => $sesi['keterangan'][$id] ?? null,
            ]));

            return $absensi;
        });

        return redirect()->route('jurnal.edit', $absensi)->with('success', 'Absensi tersimpan. Silakan isi jurnal mengajar.');
    }

    public function show(Request $request, Absensi $absensi)
    {
        $this->bolehLihat($request, $absensi);
        $absensi->load(['guru', 'editor', 'mapel', 'kelas', 'detail.siswa.kelas', 'jurnal.indikator']);

        return view('absensi.show', ['absensi' => $absensi, 'detail' => $absensi->detail->sortBy(['siswa.kelas.nama', 'siswa.nama'])]);
    }

    public function edit(Request $request, Absensi $absensi)
    {
        $this->milikSendiri($request, $absensi);
        $absensi->load(['kelas', 'detail.siswa.kelas']);
        $kelasIds = $absensi->kelas->pluck('id')->all();

        return view('absensi.form', $this->formData() + [
            'absensi' => $absensi,
            'sesi' => ['kelas' => $kelasIds, 'mapel_id' => $absensi->mapel_id, 'tanggal' => $absensi->tanggal->toDateString(), 'jam_dari' => $absensi->jam_dari, 'jam_sampai' => $absensi->jam_sampai],
            'siswa' => $absensi->detail->pluck('siswa')->sortBy(['kelas.nama', 'nama']),
            'status' => $absensi->detail->keyBy('siswa_id'),
            'bentrok' => Absensi::bentrok($kelasIds, $absensi->guru_id, $absensi->tanggal->toDateString(), $absensi->jam_dari, $absensi->jam_sampai, $absensi->id),
        ]);
    }

    public function update(Request $request, Absensi $absensi)
    {
        $this->milikSendiri($request, $absensi);
        $rules = collect($this->rulesSesi())->except(['kelas', 'kelas.*'])->all();
        $sesi = $request->validate($rules + $this->rulesStatus()) + ['kelas' => $absensi->kelas()->pluck('kelas.id')->all()];

        if ($this->butuhKonfirmasi($request, $sesi, $absensi->guru_id, $absensi->id)) {
            return back()->withInput()->with('error', 'Ada sesi lain di jam yang sama. Periksa peringatan lalu centang konfirmasi jika memang benar.');
        }

        DB::transaction(function () use ($absensi, $sesi, $request) {
            $absensi->update(collect($sesi)->only(['mapel_id', 'tanggal', 'jam_dari', 'jam_sampai'])->all() + ['updated_by' => $request->user()->id]);
            foreach ($absensi->detail as $d) {
                $d->update(['status' => $sesi['status'][$d->siswa_id] ?? $d->status, 'keterangan' => $sesi['keterangan'][$d->siswa_id] ?? null]);
            }
        });

        return redirect()->route('absensi.show', $absensi)->with('success', 'Absensi diperbarui.');
    }

    public function destroy(Request $request, Absensi $absensi)
    {
        abort_unless($request->user()->isAdmin() || (int) $absensi->guru_id === $request->user()->id, 403);
        $absensi->delete();

        return redirect()->route('absensi.index')->with('success', 'Absensi beserta jurnalnya dihapus.');
    }

    private function rulesSesi(): array
    {
        return [
            'kelas' => 'required|array|min:1',
            'kelas.*' => ['integer', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', TahunAjaran::idAktif())],
            'mapel_id' => 'required|integer|exists:mapel,id',
            'tanggal' => 'required|date|before_or_equal:today',
            'jam_dari' => 'required|integer|exists:jam_pelajaran,jam_ke',
            'jam_sampai' => 'required|integer|gte:jam_dari|exists:jam_pelajaran,jam_ke',
        ];
    }

    private function rulesStatus(): array
    {
        return [
            'status' => 'array',
            'status.*' => Rule::in(array_keys(Absensi::STATUS)),
            'keterangan' => 'array',
            'keterangan.*' => 'nullable|string|max:255',
        ];
    }

    /** Ada bentrok dan guru belum mencentang konfirmasi. */
    private function butuhKonfirmasi(Request $request, array $sesi, int $guruId, ?int $kecuali = null): bool
    {
        return ! $request->boolean('konfirmasi')
            && Absensi::bentrok($sesi['kelas'], $guruId, $sesi['tanggal'], (int) $sesi['jam_dari'], (int) $sesi['jam_sampai'], $kecuali)->isNotEmpty();
    }

    private function formData(): array
    {
        return [
            'kelasList' => Kelas::aktif()->orderBy('nama')->pluck('nama', 'id'),
            'mapelList' => Mapel::orderBy('nama')->pluck('nama', 'id'),
            'jamList' => JamPelajaran::orderBy('jam_ke')->get(),
        ];
    }

    private function bolehLihat(Request $request, Absensi $absensi): void
    {
        abort_unless($request->user()->isAdmin() || (int) $absensi->guru_id === $request->user()->id, 403);
    }

    private function milikSendiri(Request $request, Absensi $absensi): void
    {
        abort_unless((int) $absensi->guru_id === $request->user()->id, 403);
    }
}
