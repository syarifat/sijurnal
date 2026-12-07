@extends('layouts.app')
@section('title', 'Jurnal Mengajar')
@section('subtitle', 'Jurnal dibuat dari sesi absensi. Isi absensi dulu, lalu jurnalnya muncul di sini.')

@section('content')
@php $tab = request('status'); @endphp
<div class="mb-4 flex gap-2">
    @foreach (['' => 'Semua', 'belum' => 'Belum diisi'.($belum ? " ($belum)" : ''), 'sudah' => 'Sudah diisi'] as $key => $label)
        <a href="{{ route('jurnal.index', $key ? ['status' => $key] : []) }}" @class(['rounded-xl px-3.5 py-2 text-sm font-medium transition', 'bg-brand-600 text-white' => $tab == $key, 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' => $tab != $key])>{{ $label }}</a>
    @endforeach
</div>

<div class="space-y-3">
    @forelse ($rows as $a)
        <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:p-5">
            <div class="grid size-12 shrink-0 place-items-center rounded-xl bg-slate-100 text-center leading-none">
                <span class="text-lg font-bold text-slate-900">{{ $a->tanggal->format('d') }}</span>
                <span class="text-[10px] font-semibold uppercase text-slate-500">{{ $a->tanggal->translatedFormat('M') }}</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-slate-900">{{ $a->mapel->nama }}</p>
                <p class="text-sm text-slate-500">{{ $a->kelas->pluck('nama')->join(', ') }} · {{ $a->jamLabel() }}</p>
                @if ($a->jurnal)<p class="mt-1 line-clamp-1 text-sm text-slate-600">{{ $a->jurnal->materi }}</p>@endif
            </div>
            <div class="flex items-center gap-3">
                @include('partials.jurnal-badge')
                <a href="{{ route('jurnal.edit', $a) }}" @class(['btn btn-sm', 'btn-primary' => ! $a->jurnal, 'btn-light' => $a->jurnal])>{{ $a->jurnal ? 'Edit' : 'Isi Jurnal' }}</a>
            </div>
        </div>
    @empty
        <div class="card px-6 py-14 text-center">
            <p class="font-semibold text-slate-900">Belum ada sesi</p>
            <p class="mt-1 text-sm text-slate-500">Jurnal muncul setelah kamu mengisi absensi.</p>
            <a href="{{ route('absensi.create') }}" class="btn btn-primary mt-5">Isi Absensi</a>
        </div>
    @endforelse
</div>
@if ($rows->hasPages())<div class="mt-6">{{ $rows->links() }}</div>@endif
@endsection
