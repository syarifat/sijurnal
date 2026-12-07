@extends('layouts.app')
@section('title', 'Riwayat Absensi')
@section('subtitle', auth()->user()->isAdmin() ? 'Semua sesi absensi dari seluruh guru.' : 'Sesi absensi yang sudah kamu isi.')
@section('actions')
    @unless (auth()->user()->isAdmin())
        <a href="{{ route('absensi.create') }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus', 'class' => 'size-4']) Isi Absensi</a>
    @endunless
@endsection

@section('content')
<div class="card overflow-hidden">
    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row">
        <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="input sm:w-48" aria-label="Tanggal">
        <select name="kelas" class="input sm:w-56" aria-label="Kelas">
            <option value="">Semua kelas</option>
            @foreach ($kelasList as $id => $nama)<option value="{{ $id }}" @selected(request('kelas') == $id)>{{ $nama }}</option>@endforeach
        </select>
        <button class="btn btn-light">Filter</button>
        @if (request()->hasAny(['tanggal', 'kelas']))<a href="{{ route('absensi.index') }}" class="btn btn-light">Reset</a>@endif
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/60">
                <tr>
                    <th class="th">Tanggal</th>
                    <th class="th">Kelas · Mapel</th>
                    @if (auth()->user()->isAdmin())<th class="th">Guru</th>@endif
                    <th class="th">Kehadiran</th>
                    <th class="th">Jurnal</th>
                    <th class="th text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $a)
                    <tr class="hover:bg-slate-50/60">
                        <td class="td whitespace-nowrap">
                            <p class="font-medium text-slate-900">{{ $a->tanggal->translatedFormat('d M Y') }}</p>
                            <p class="text-xs text-slate-500">{{ $a->jamLabel() }}</p>
                        </td>
                        <td class="td">
                            <p class="font-medium text-slate-900">{{ $a->kelas->pluck('nama')->join(', ') }}</p>
                            <p class="text-xs text-slate-500">{{ $a->mapel->nama }}</p>
                        </td>
                        @if (auth()->user()->isAdmin())<td class="td">{{ $a->guru->name }}</td>@endif
                        <td class="td whitespace-nowrap">
                            <span class="font-semibold text-emerald-700">{{ $a->hadir_count }}</span> hadir
                            @if ($a->tidak_hadir_count)<span class="text-slate-400">·</span> <span class="font-semibold text-rose-600">{{ $a->tidak_hadir_count }}</span> tidak @endif
                        </td>
                        <td class="td">@include('partials.jurnal-badge')</td>
                        <td class="td text-right"><a href="{{ route('absensi.show', $a) }}" class="btn btn-light btn-sm">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">Belum ada data absensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())<div class="border-t border-slate-100 p-4">{{ $rows->links() }}</div>@endif
</div>
@endsection
