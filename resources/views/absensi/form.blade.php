@extends('layouts.app')
@section('title', $absensi ? 'Edit Absensi' : 'Isi Absensi')
@section('subtitle', $absensi ? 'Ubah status kehadiran atau detail sesi.' : 'Pilih kelas, mapel, dan jam. Semua siswa otomatis hadir, ubah yang tidak hadir saja.')

@php
    $warna = [
        'hadir' => 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:ring-emerald-600',
        'izin' => 'peer-checked:bg-sky-600 peer-checked:text-white peer-checked:ring-sky-600',
        'sakit' => 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:ring-amber-500',
        'alpa' => 'peer-checked:bg-rose-600 peer-checked:text-white peer-checked:ring-rose-600',
    ];
    $v = fn ($key, $default = null) => old($key, $sesi[$key] ?? $default);
@endphp

@section('content')
<div class="space-y-6">
    {{-- Detail sesi. Saat buat baru, ini form GET untuk memuat daftar siswa. --}}
    <div class="card p-5 sm:p-6">
        <h2 class="text-base font-semibold text-slate-900">Detail Sesi</h2>
        @if ($absensi)
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($absensi->kelas as $k)<span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $k->nama }}</span>@endforeach
            </div>
        @endif

        {{-- Saat edit, field sesi ikut terkirim bersama form daftar siswa lewat atribut form="form-absen". --}}
        <{{ $absensi ? 'div' : 'form' }} id="form-sesi" @unless ($absensi) method="GET" action="{{ route('absensi.create') }}" @endunless class="mt-4 space-y-5">
            @if (! $absensi)
                <fieldset>
                    <legend class="label">Kelas <span class="text-rose-500">*</span> <span class="font-normal text-slate-500">— pilih lebih dari satu untuk kelas gabungan</span></legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($kelasList as $id => $nama)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="kelas[]" value="{{ $id }}" class="peer sr-only" @checked(in_array($id, (array) $v('kelas', [])))>
                                <span class="inline-flex rounded-xl px-3.5 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-300 transition hover:bg-slate-50 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $nama }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('kelas')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </fieldset>
            @endif

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2 lg:col-span-1">
                    <label for="mapel_id" class="label">Mata Pelajaran <span class="text-rose-500">*</span></label>
                    <select id="mapel_id" name="mapel_id" @if ($absensi) form="form-absen" @endif class="input" required>
                        <option value="">— Pilih —</option>
                        @foreach ($mapelList as $id => $nama)<option value="{{ $id }}" @selected($v('mapel_id') == $id)>{{ $nama }}</option>@endforeach
                    </select>
                    @error('mapel_id')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tanggal" class="label">Tanggal <span class="text-rose-500">*</span></label>
                    <input id="tanggal" type="date" @if ($absensi) form="form-absen" @endif name="tanggal" value="{{ $v('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" class="input" required>
                    @error('tanggal')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="jam_dari" class="label">Dari jam ke- <span class="text-rose-500">*</span></label>
                    <select id="jam_dari" name="jam_dari" @if ($absensi) form="form-absen" @endif class="input" required>
                        @foreach ($jamList as $j)<option value="{{ $j->jam_ke }}" @selected($v('jam_dari') == $j->jam_ke)>{{ $j->jam_ke }} · {{ substr($j->mulai, 0, 5) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="jam_sampai" class="label">Sampai jam ke- <span class="text-rose-500">*</span></label>
                    <select id="jam_sampai" name="jam_sampai" @if ($absensi) form="form-absen" @endif class="input" required>
                        @foreach ($jamList as $j)<option value="{{ $j->jam_ke }}" @selected($v('jam_sampai') == $j->jam_ke)>{{ $j->jam_ke }} · {{ substr($j->selesai, 0, 5) }}</option>@endforeach
                    </select>
                    @error('jam_sampai')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            @if (! $absensi)
                <button class="btn btn-light">{{ $sesi ? 'Muat Ulang Siswa' : 'Tampilkan Siswa' }}</button>
            @endif
        </{{ $absensi ? 'div' : 'form' }}>
    </div>

    @if ($sesi)
        {{-- Peringatan bentrok jam --}}
        @if ($bentrok->isNotEmpty())
            <div class="rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200" role="alert">
                <div class="flex gap-3">
                    <span class="text-amber-600">@include('partials.icon', ['name' => 'warning', 'class' => 'size-6'])</span>
                    <div class="flex-1">
                        <h3 class="font-semibold text-amber-900">Jam ini sudah terisi</h3>
                        <p class="mt-1 text-sm text-amber-800">Pastikan kelas dan jam yang dipilih benar. Kalau yang salah input adalah guru lain, hubungi guru tersebut atau admin.</p>
                        <ul class="mt-3 space-y-2">
                            @foreach ($bentrok as $b)
                                <li class="rounded-xl bg-white/70 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200">
                                    <span class="font-semibold">{{ $b->kelas->pluck('nama')->join(', ') }}</span> · {{ $b->jamLabel() }} ·
                                    {{ $b->mapel->nama }} · diisi oleh <span class="font-semibold">{{ $b->guru->name }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- Daftar siswa --}}
        <form method="POST" action="{{ $absensi ? route('absensi.update', $absensi) : route('absensi.store') }}" class="card overflow-hidden" id="form-absen">
            @csrf
            @if ($absensi) @method('PUT') @endif
            @if (! $absensi)
                @foreach ($sesi['kelas'] as $k)<input type="hidden" name="kelas[]" value="{{ $k }}">@endforeach
                @foreach (['mapel_id', 'tanggal', 'jam_dari', 'jam_sampai'] as $f)<input type="hidden" name="{{ $f }}" value="{{ $sesi[$f] }}">@endforeach
            @endif

            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Daftar Siswa <span class="font-normal text-slate-500">({{ $siswa->count() }})</span></h2>
                    <p id="ringkasan" class="mt-0.5 text-sm text-slate-500"></p>
                </div>
                <button type="button" onclick="semuaHadir()" class="btn btn-light btn-sm">Set semua hadir</button>
            </div>

            <ul class="divide-y divide-slate-100">
                @php $kelasSebelum = null; @endphp
                @forelse ($siswa as $s)
                    @if (count($sesi['kelas']) > 1 && $kelasSebelum !== $s->kelas_id)
                        <li class="bg-slate-50 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:px-6">{{ $s->kelas->nama }}</li>
                        @php $kelasSebelum = $s->kelas_id; @endphp
                    @endif
                    @php $pilih = old("status.$s->id", $status[$s->id]->status ?? 'hadir'); @endphp
                    <li class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:px-6">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $s->nama }}</p>
                            <p class="text-xs text-slate-500">NIS {{ $s->nis }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="flex gap-1.5" role="radiogroup" aria-label="Status {{ $s->nama }}">
                                @foreach (\App\Models\Absensi::STATUS as $key => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="status[{{ $s->id }}]" value="{{ $key }}" class="peer sr-only status-radio" @checked($pilih === $key)>
                                        <span class="inline-flex w-14 justify-center rounded-lg py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200 transition hover:bg-slate-50 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 {{ $warna[$key] }}">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <input name="keterangan[{{ $s->id }}]" value="{{ old("keterangan.$s->id", $status[$s->id]->keterangan ?? '') }}" placeholder="Keterangan" aria-label="Keterangan {{ $s->nama }}" class="input w-full py-1.5 sm:w-40">
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-12 text-center text-sm text-slate-500">Belum ada siswa di kelas ini. Minta admin menambahkan data siswa.</li>
                @endforelse
            </ul>

            <div class="space-y-4 border-t border-slate-100 bg-slate-50/60 p-4 sm:px-6">
                @if ($bentrok->isNotEmpty())
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Saya sudah memeriksa peringatan di atas dan data ini memang benar (misalnya team teaching).
                    </label>
                @endif
                <div class="flex gap-3">
                    <button class="btn btn-primary">{{ $absensi ? 'Simpan Perubahan' : 'Simpan & Lanjut Isi Jurnal' }}</button>
                    <a href="{{ $absensi ? route('absensi.show', $absensi) : route('dashboard') }}" class="btn btn-light">Batal</a>
                </div>
            </div>
        </form>
    @endif
</div>

<script>
    function ringkas() {
        const el = document.getElementById('ringkasan');
        if (!el) return;
        const hitung = { hadir: 0, izin: 0, sakit: 0, alpa: 0 };
        document.querySelectorAll('.status-radio:checked').forEach(r => hitung[r.value]++);
        el.textContent = `Hadir ${hitung.hadir} · Izin ${hitung.izin} · Sakit ${hitung.sakit} · Alpa ${hitung.alpa}`;
    }
    function semuaHadir() {
        document.querySelectorAll('.status-radio[value=hadir]').forEach(r => r.checked = true);
        ringkas();
    }
    document.addEventListener('change', e => e.target.classList.contains('status-radio') && ringkas());
    ringkas();
</script>
@endsection
