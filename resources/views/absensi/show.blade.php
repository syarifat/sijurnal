@extends('layouts.app')
@section('title', 'Detail Absensi')
@section('subtitle', $absensi->tanggal->translatedFormat('l, d F Y').' · '.$absensi->jamLabel())
@php $milik = (int) $absensi->guru_id === auth()->id(); @endphp
@section('actions')
    @if ($milik)
        <a href="{{ route('absensi.edit', $absensi) }}" class="btn btn-light">@include('partials.icon', ['name' => 'pencil', 'class' => 'size-4']) Edit Absensi</a>
        <a href="{{ route('jurnal.edit', $absensi) }}" class="btn btn-primary">{{ $absensi->jurnal ? 'Edit Jurnal' : 'Isi Jurnal' }}</a>
    @endif
    <form method="POST" action="{{ route('absensi.destroy', $absensi) }}" onsubmit="return confirm('Hapus absensi ini beserta jurnalnya? Tindakan ini tidak bisa dibatalkan.')">
        @csrf @method('DELETE')
        <button class="btn btn-danger">@include('partials.icon', ['name' => 'trash', 'class' => 'size-4']) Hapus</button>
    </form>
@endsection

@php
    $rekap = $detail->countBy('status');
    $warna = ['hadir' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'izin' => 'bg-sky-50 text-sky-700 ring-sky-200', 'sakit' => 'bg-amber-50 text-amber-700 ring-amber-200', 'alpa' => 'bg-rose-50 text-rose-700 ring-rose-200'];
@endphp

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-1">
        <div class="card p-5">
            <dl class="space-y-4 text-sm">
                <div><dt class="text-slate-500">Kelas</dt><dd class="mt-1 flex flex-wrap gap-1.5">@foreach ($absensi->kelas as $k)<span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $k->nama }}</span>@endforeach</dd></div>
                <div><dt class="text-slate-500">Mata Pelajaran</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $absensi->mapel->nama }}</dd></div>
                <div><dt class="text-slate-500">Guru</dt><dd class="mt-0.5 font-semibold text-slate-900">{{ $absensi->guru->name }}</dd></div>
                <div>
                    <dt class="text-slate-500">Dicatat</dt>
                    <dd class="mt-0.5 text-slate-700">{{ $absensi->created_at->translatedFormat('d M Y H:i') }}
                        @if ($absensi->editor)<br><span class="text-xs text-slate-500">Diubah {{ $absensi->editor->name }}, {{ $absensi->updated_at->translatedFormat('d M Y H:i') }}</span>@endif
                    </dd>
                </div>
            </dl>
        </div>
        <div class="grid grid-cols-2 gap-3">
            @foreach (\App\Models\Absensi::STATUS as $key => $label)
                <div class="rounded-2xl p-4 ring-1 {{ $warna[$key] }}"><p class="text-xs font-medium">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ $rekap[$key] ?? 0 }}</p></div>
            @endforeach
        </div>
        <div class="card p-5">
            <div class="flex items-center justify-between"><h2 class="font-semibold text-slate-900">Jurnal</h2>@include('partials.jurnal-badge', ['a' => $absensi])</div>
            @if ($j = $absensi->jurnal)
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-slate-500">Materi</dt><dd class="mt-0.5 whitespace-pre-line text-slate-800">{{ $j->materi }}</dd></div>
                    @if ($j->kegiatan)<div><dt class="text-slate-500">Kegiatan</dt><dd class="mt-0.5 whitespace-pre-line text-slate-800">{{ $j->kegiatan }}</dd></div>@endif
                    @if ($j->catatan)<div><dt class="text-slate-500">Catatan</dt><dd class="mt-0.5 whitespace-pre-line text-slate-800">{{ $j->catatan }}</dd></div>@endif
                    @if ($j->indikator->isNotEmpty())
                        <div><dt class="text-slate-500">Alat ajar</dt><dd class="mt-1 flex flex-wrap gap-1.5">@foreach ($j->indikator as $i)<span class="badge bg-slate-100 text-slate-700">{{ $i->nama }}</span>@endforeach</dd></div>
                    @endif
                </dl>
            @else
                <p class="mt-3 text-sm text-slate-500">Jurnal untuk sesi ini belum diisi.</p>
            @endif
        </div>
    </div>

    <div class="card overflow-hidden lg:col-span-2">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Daftar Siswa ({{ $detail->count() }})</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/60"><tr><th class="th w-12">#</th><th class="th">Nama</th><th class="th">Kelas</th><th class="th">Status</th><th class="th">Keterangan</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($detail as $d)
                        <tr>
                            <td class="td text-slate-400">{{ $loop->iteration }}</td>
                            <td class="td"><p class="font-medium text-slate-900">{{ $d->siswa->nama }}</p><p class="text-xs text-slate-500">{{ $d->siswa->nis }}</p></td>
                            <td class="td">{{ $d->siswa->kelas->nama }}</td>
                            <td class="td"><span class="badge ring-1 {{ $warna[$d->status] }}">{{ \App\Models\Absensi::STATUS[$d->status] }}</span></td>
                            <td class="td text-slate-500">{{ $d->keterangan ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
