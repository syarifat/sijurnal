@extends('layouts.app')
@section('title', $tabel['judul'])
@section('subtitle', $tabel['subjudul'])
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}" class="btn btn-light">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Excel</a>
    <a href="{{ request()->fullUrlWithQuery(['format' => 'cetak']) }}" target="_blank" class="btn btn-light">@include('partials.icon', ['name' => 'printer', 'class' => 'size-4']) Cetak / PDF</a>
@endsection

@section('content')
<form method="GET" class="card mb-6 grid gap-4 p-4 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
    <div>
        <label for="tahun" class="label">Tahun ajaran</label>
        {{-- Daftar kelas mengikuti tahun ajaran, jadi pilihan kelas dikosongkan saat tahun diganti. --}}
        <select id="tahun" name="tahun" class="input" onchange="if (this.form.kelas) this.form.kelas.value = ''">
            @foreach ($tahunList as $id => $nama)<option value="{{ $id }}" @selected($f['tahun'] == $id)>{{ $nama }}</option>@endforeach
        </select>
    </div>
    @if ($jenis !== 'alat')
    <div>
        <label for="periode" class="label">Periode</label>
        <select id="periode" name="periode" class="input">
            @foreach (['' => 'Pilih tanggal', 'ganjil' => 'Semester Ganjil', 'genap' => 'Semester Genap', 'setahun' => 'Satu tahun ajaran'] as $v => $label)
                <option value="{{ $v }}" @selected($f['periode'] === ($v ?: null))>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="dari" class="label">Dari tanggal</label>
        <input id="dari" type="date" name="dari" value="{{ $f['dari'] }}" class="input" onchange="this.form.periode.value = ''">
    </div>
    <div>
        <label for="sampai" class="label">Sampai tanggal</label>
        <input id="sampai" type="date" name="sampai" value="{{ $f['sampai'] }}" class="input" onchange="this.form.periode.value = ''">
        @error('sampai')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
    </div>
    @endif
    @if ($jenis === 'kehadiran')
        @foreach (['kelas' => ['Kelas', 'Semua kelas', $kelasList], 'mapel' => ['Mata pelajaran', 'Semua mapel', $mapelList]] as $name => [$label, $semua, $opsi])
            <div>
                <label for="{{ $name }}" class="label">{{ $label }}</label>
                <select id="{{ $name }}" name="{{ $name }}" class="input">
                    <option value="">{{ $semua }}</option>
                    @foreach ($opsi as $id => $nama)<option value="{{ $id }}" @selected($f[$name] == $id)>{{ $nama }}</option>@endforeach
                </select>
            </div>
        @endforeach
    @else
        <div class="xl:col-span-2">
            <label for="guru" class="label">Guru</label>
            <select id="guru" name="guru" class="input">
                <option value="">Semua guru</option>
                @foreach ($guruList as $id => $nama)<option value="{{ $id }}" @selected($f['guru'] == $id)>{{ $nama }}</option>@endforeach
            </select>
        </div>
    @endif
    <button class="btn btn-primary sm:self-end">Tampilkan</button>
</form>

<div class="card overflow-hidden">
    @if (isset($tabel['kembali']) || isset($tabel['petunjuk']))
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm">
            <span class="text-slate-500">{{ $tabel['petunjuk'] ?? '' }}</span>
            @isset($tabel['kembali'])<a href="{{ $tabel['kembali'] }}" class="font-medium text-brand-700 hover:underline">&larr; Kembali ke ringkasan</a>@endisset
        </div>
    @endif
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50/60">
                <tr>@foreach ($tabel['kolom'] as $k)<th class="th whitespace-nowrap">{{ $k }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tabel['baris'] as $i => $baris)
                    <tr class="hover:bg-slate-50/60">
                        @foreach ($baris as $j => $v)
                            {{-- Isi sel ditulis satu baris: sel teks panjang memakai whitespace-pre-line. --}}
                            <td @class(['td align-top', 'text-right tabular-nums whitespace-nowrap' => is_int($v) || is_float($v), 'font-medium text-slate-900' => $j === 0 && isset($tabel['tautan']), 'whitespace-pre-line min-w-48' => is_string($v) && strlen($v) > 40])>@if ($j === 0 && isset($tabel['tautan'][$i]))<a href="{{ $tabel['tautan'][$i] }}" class="text-brand-700 hover:underline">{{ $v }}</a>@else @include('rekap._nilai', ['kolom' => $tabel['kolom'][$j]])@endif</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($tabel['kolom']) }}" class="px-4 py-12 text-center text-sm text-slate-500">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
