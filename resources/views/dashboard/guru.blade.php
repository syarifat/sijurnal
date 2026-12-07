@extends('layouts.app')
@section('title', 'Halo, '.strtok(auth()->user()->name, ','))
@section('subtitle', $tanggal->translatedFormat('l, d F Y'))
@section('actions')
    <a href="{{ route('absensi.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus', 'class' => 'size-4']) Isi Absensi</a>
@endsection

@section('content')
<div class="grid gap-4 sm:grid-cols-3">
    @include('partials.stat', ['label' => 'Sesi hari ini', 'value' => $sesi->count(), 'icon' => 'clipboard', 'tone' => 'bg-brand-50 text-brand-600'])
    @include('partials.stat', ['label' => 'Siswa tidak hadir', 'value' => ($rekap['izin'] ?? 0) + ($rekap['sakit'] ?? 0) + ($rekap['alpa'] ?? 0), 'icon' => 'users', 'tone' => 'bg-rose-50 text-rose-600'])
    @include('partials.stat', ['label' => 'Jurnal belum diisi', 'value' => $belumJurnalCount, 'icon' => 'pencil', 'tone' => 'bg-amber-50 text-amber-600'])
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Sesi Hari Ini</h2></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($sesi as $a)
                <li><a href="{{ route('absensi.show', $a) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $a->mapel->nama }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $a->kelas->pluck('nama')->join(', ') }} · {{ $a->jamLabel() }}</p>
                    </div>
                    @include('partials.jurnal-badge')
                </a></li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada absensi hari ini.</li>
            @endforelse
        </ul>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Jurnal Belum Diisi</h2>
            <a href="{{ route('jurnal.index', ['status' => 'belum']) }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat semua</a>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($belumJurnal as $a)
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $a->mapel->nama }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $a->tanggal->translatedFormat('d M') }} · {{ $a->kelas->pluck('nama')->join(', ') }} · {{ $a->jamLabel() }}</p>
                    </div>
                    <a href="{{ route('jurnal.edit', $a) }}" class="btn btn-primary btn-sm">Isi</a>
                </li>
            @empty
                <li class="px-5 py-10 text-center text-sm text-slate-500">Semua jurnal sudah terisi. Mantap!</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
