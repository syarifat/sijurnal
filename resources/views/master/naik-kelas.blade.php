@extends('layouts.app')
@section('title', 'Naikkan Kelas')
@section('subtitle', 'Pindah ke tahun ajaran baru: siswa naik kelas, kelas XII lulus.')
@section('actions')
    <a href="{{ route('master.index', 'tahun') }}" class="btn btn-light">Kembali ke Tahun Ajaran</a>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-3">
        <form method="GET" class="card p-5 sm:p-6">
            <p class="text-sm text-slate-600">Tahun ajaran aktif: <span class="font-semibold text-slate-900">{{ $asal?->nama ?? '—' }}</span></p>
            @if ($tujuanList->isEmpty())
                <p class="mt-4 text-sm text-slate-600">Belum ada tahun ajaran setelah {{ $asal?->nama ?? 'tahun aktif' }}.
                    <a href="{{ route('master.create', 'tahun') }}" class="font-medium text-brand-700 hover:underline">Tambah tahun ajaran baru</a> dulu, lalu kembali ke halaman ini.</p>
            @else
                <label for="tujuan" class="label mt-4">Naik ke tahun ajaran <span class="text-rose-500">*</span></label>
                <div class="flex gap-3">
                    <select id="tujuan" name="tujuan" class="input" required onchange="this.form.submit()">
                        <option value="">— Pilih —</option>
                        @foreach ($tujuanList as $id => $nama)<option value="{{ $id }}" @selected($tujuan?->id === $id)>{{ $nama }}</option>@endforeach
                    </select>
                    <button class="btn btn-light">Lihat rencana</button>
                </div>
            @endif
        </form>

        @if ($tujuan)
            <form method="POST" action="{{ route('naik-kelas.store') }}" class="card overflow-hidden">
                @csrf
                <input type="hidden" name="tujuan" value="{{ $tujuan->id }}">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50/60">
                            <tr><th class="th">Kelas {{ $asal->nama }}</th><th class="th text-right">Siswa aktif</th><th class="th">Menjadi ({{ $tujuan->nama }})</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rencana as $r)
                                <tr>
                                    <td class="td font-medium text-slate-900">{{ $r['kelas']->nama }}</td>
                                    <td class="td text-right tabular-nums">{{ $r['jumlah'] }}</td>
                                    <td class="td">
                                        @if ($r['aksi'] === 'naik') {{ $r['ke'] }}
                                        @elseif ($r['aksi'] === 'lulus') <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Lulus (nonaktif)</span>
                                        @else <span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">Tidak dipindah</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-12 text-center text-sm text-slate-500">Tidak ada kelas di tahun ajaran {{ $asal->nama }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="space-y-4 border-t border-slate-100 bg-slate-50/60 p-4 sm:px-6">
                    @if ($rencana->contains('aksi', 'lewati'))
                        <p class="text-sm text-amber-700">Kelas bertanda "Tidak dipindah" namanya tidak diawali X, XI, atau XII. Siswanya tetap di kelas lama; pindahkan lewat Data Siswa bila perlu.</p>
                    @endif
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Saya sudah memeriksa rencana di atas. Tahun ajaran {{ $tujuan->nama }} akan menjadi tahun aktif.
                    </label>
                    @error('konfirmasi')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    @error('tujuan')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                    <button class="btn btn-primary">Naikkan Kelas</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card h-fit p-5 text-sm text-slate-600 sm:p-6 lg:col-span-2">
        <h2 class="font-semibold text-slate-900">Urutan ganti tahun ajaran</h2>
        <ol class="mt-3 list-decimal space-y-2 pl-5">
            <li>Tambah tahun ajaran baru di menu Tahun Ajaran (status: tidak aktif).</li>
            <li>Di halaman ini pilih tahun baru, periksa rencana, lalu Naikkan Kelas. Siswa X dan XI pindah ke kelas bernama sama di tahun baru, siswa XII menjadi nonaktif (lulus).</li>
            <li>Masukkan siswa baru kelas X lewat Import Excel di Data Siswa. Kelasnya dibuat otomatis di tahun aktif.</li>
        </ol>
        <p class="mt-3">Riwayat absensi dan rekap tahun lalu tidak berubah: setiap absen menyimpan kelas siswa saat itu.</p>
    </div>
</div>
@endsection
