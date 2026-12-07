@extends('layouts.app')
@section('title', $cfg['title'])
@section('subtitle', $rows->total().' data')
@section('actions')
    @if ($resource === 'siswa')
        <a href="{{ route('siswa.import') }}" class="btn btn-light">@include('partials.icon', ['name' => 'upload', 'class' => 'size-4']) Import Excel</a>
    @elseif ($resource === 'tahun')
        <a href="{{ route('naik-kelas.create') }}" class="btn btn-light">@include('partials.icon', ['name' => 'arrow-up', 'class' => 'size-4']) Naikkan Kelas</a>
    @elseif ($resource === 'alat')
        <form method="POST" action="{{ route('alat-ajar.salin') }}" onsubmit="return confirm('Salin daftar alat ajar dari tahun ajaran sebelumnya ke tahun ajaran aktif?')">
            @csrf
            <button class="btn btn-light">@include('partials.icon', ['name' => 'list', 'class' => 'size-4']) Salin dari Tahun Lalu</button>
        </form>
    @endif
    <a href="{{ route('master.create', $resource) }}" class="btn btn-primary">@include('partials.icon', ['name' => 'plus', 'class' => 'size-4']) Tambah</a>
@endsection

@php
    $kolom = array_filter($cfg['fields'], fn ($f) => ($f['type'] ?? 'text') !== 'password');
    $opsi = collect($kolom)->filter(fn ($f) => ($f['type'] ?? '') === 'select')->map(fn ($f) => \App\Http\Controllers\Admin\MasterController::options($f));
@endphp

@section('content')
<div class="card overflow-hidden">
    <form method="GET" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">@include('partials.icon', ['name' => 'search', 'class' => 'size-4'])</span>
            <input name="q" value="{{ $q }}" placeholder="Cari…" class="input pl-9" aria-label="Cari">
        </div>
        @isset($cfg['filter'])
            <select name="filter" class="input sm:w-56" aria-label="Filter {{ $cfg['fields'][$cfg['filter']]['label'] }}" onchange="this.form.submit()">
                <option value="">Semua {{ strtolower($cfg['fields'][$cfg['filter']]['label']) }}</option>
                @foreach ($opsi[$cfg['filter']] as $id => $nama)
                    <option value="{{ $id }}" @selected($filter == $id)>{{ $nama }}</option>
                @endforeach
            </select>
        @endisset
        <button class="btn btn-light">Cari</button>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/60">
                <tr>
                    <th class="th w-12">#</th>
                    @foreach ($kolom as $f)<th class="th">{{ $f['label'] }}</th>@endforeach
                    <th class="th text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr class="hover:bg-slate-50/60">
                        <td class="td text-slate-400">{{ $rows->firstItem() + $loop->index }}</td>
                        @foreach ($kolom as $name => $f)
                            @php $v = $row->$name; @endphp
                            <td @class(['td', 'font-medium text-slate-900' => $loop->first])>
                                @if (isset($opsi[$name])) {{ $opsi[$name][$v] ?? '—' }}
                                @elseif (($f['type'] ?? '') === 'time') {{ substr($v, 0, 5) }}
                                @elseif (($f['type'] ?? '') === 'date') {{ $v ? \Illuminate\Support\Carbon::parse($v)->translatedFormat('d M Y') : '—' }}
                                @else {{ $v ?? '—' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="td">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('master.edit', [$resource, $row->id]) }}" class="btn btn-light btn-sm">Edit</a>
                                <form method="POST" action="{{ route('master.destroy', [$resource, $row->id]) }}" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($kolom) + 2 }}" class="px-4 py-12 text-center text-sm text-slate-500">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())<div class="border-t border-slate-100 p-4">{{ $rows->links() }}</div>@endif
</div>
@endsection
