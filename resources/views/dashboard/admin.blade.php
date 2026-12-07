@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', $tanggal->translatedFormat('l, d F Y'))
@section('actions')
    <form method="GET" class="flex gap-2">
        <input type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" class="input" aria-label="Tanggal" onchange="this.form.submit()">
    </form>
@endsection

@php
    $tidakHadir = ($rekap['izin'] ?? 0) + ($rekap['sakit'] ?? 0) + ($rekap['alpa'] ?? 0);
    $belum = $sesi->whereNull('jurnal');
@endphp

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @include('partials.stat', ['label' => 'Sesi absensi', 'value' => $sesi->count(), 'icon' => 'clipboard', 'tone' => 'bg-brand-50 text-brand-600'])
    @include('partials.stat', ['label' => 'Siswa hadir', 'value' => $rekap['hadir'] ?? 0, 'icon' => 'check', 'tone' => 'bg-emerald-50 text-emerald-600'])
    @include('partials.stat', ['label' => 'Izin · Sakit · Alpa', 'value' => $tidakHadir, 'icon' => 'users', 'tone' => 'bg-rose-50 text-rose-600'])
    @include('partials.stat', ['label' => 'Jurnal belum diisi', 'value' => $belum->count(), 'icon' => 'pencil', 'tone' => 'bg-amber-50 text-amber-600'])
</div>

<div class="card mt-6 overflow-hidden">
    <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-slate-900">Peta Kelas × Jam Pelajaran</h2>
            <p class="text-sm text-slate-500">Sel kosong = belum ada absensi. Merah = lebih dari satu sesi di jam yang sama.</p>
        </div>
        <div class="flex gap-3 text-xs text-slate-500">
            <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-brand-100 ring-1 ring-brand-500/40"></span>Terisi</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-rose-100 ring-1 ring-rose-400"></span>Bentrok</span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full border-separate border-spacing-1 p-3 text-xs">
            <thead>
                <tr>
                    <th class="sticky left-0 z-10 bg-white px-2 py-1 text-left font-semibold text-slate-500">Kelas</th>
                    @foreach ($jamList as $j)<th class="min-w-24 px-1 py-1 text-center font-semibold text-slate-500">Jam {{ $j->jam_ke }}<span class="block font-normal text-slate-400">{{ substr($j->mulai, 0, 5) }}</span></th>@endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($kelasList as $k)
                    <tr>
                        <th class="sticky left-0 z-10 whitespace-nowrap bg-white px-2 py-1 text-left text-sm font-semibold text-slate-800">{{ $k->nama }}</th>
                        @foreach ($jamList as $j)
                            @php $isi = $peta[$k->id][$j->jam_ke] ?? []; @endphp
                            <td class="p-0 align-top">
                                @if (count($isi) === 0)
                                    <div class="h-12 rounded-lg bg-slate-50 ring-1 ring-slate-100"></div>
                                @else
                                    <a href="{{ route('absensi.show', $isi[0]) }}" title="{{ collect($isi)->map(fn ($s) => $s->mapel->nama.' — '.$s->guru->name)->join("\n") }}"
                                       @class(['block h-12 overflow-hidden rounded-lg px-2 py-1.5 leading-tight ring-1 transition hover:brightness-95', 'bg-brand-50 ring-brand-500/30 text-brand-900' => count($isi) === 1, 'bg-rose-100 ring-rose-400 text-rose-900' => count($isi) > 1])>
                                        <span class="block truncate font-semibold">{{ count($isi) > 1 ? count($isi).' sesi bentrok' : ($isi[0]->mapel->kode ?: $isi[0]->mapel->nama) }}</span>
                                        <span class="block truncate opacity-75">{{ collect($isi)->pluck('guru.name')->unique()->map(fn ($n) => strtok($n, ','))->join(', ') }}</span>
                                    </a>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ $jamList->count() + 1 }}" class="py-10 text-center text-sm text-slate-500">Belum ada data kelas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-6 overflow-hidden">
    <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Jurnal Belum Diisi</h2></div>
    <ul class="divide-y divide-slate-100">
        @forelse ($belum as $s)
            <li class="flex items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $s->guru->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $s->kelas->pluck('nama')->join(', ') }} · {{ $s->mapel->nama }} · {{ $s->jamLabel() }}</p>
                </div>
                <a href="{{ route('absensi.show', $s) }}" class="btn btn-light btn-sm">Detail</a>
            </li>
        @empty
            <li class="px-5 py-10 text-center text-sm text-slate-500">Semua jurnal pada tanggal ini sudah diisi.</li>
        @endforelse
    </ul>
</div>
@endsection
