@extends('layouts.app')
@section('title', $jurnal ? 'Edit Jurnal' : 'Isi Jurnal')
@section('subtitle', $absensi->mapel->nama.' · '.$absensi->kelas->pluck('nama')->join(', ').' · '.$absensi->tanggal->translatedFormat('d M Y').' · '.$absensi->jamLabel())

@section('content')
<form method="POST" action="{{ route('jurnal.update', $absensi) }}" class="card max-w-3xl p-6 sm:p-8">
    @csrf @method('PUT')
    <div class="space-y-5">
        <div>
            <label for="materi" class="label">Materi <span class="text-rose-500">*</span></label>
            <textarea id="materi" name="materi" rows="3" class="input" required placeholder="Materi yang diajarkan hari ini">{{ old('materi', $jurnal?->materi) }}</textarea>
            @error('materi')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="kegiatan" class="label">Kegiatan Pembelajaran</label>
            <textarea id="kegiatan" name="kegiatan" rows="3" class="input" placeholder="Ringkasan kegiatan di kelas">{{ old('kegiatan', $jurnal?->kegiatan) }}</textarea>
            @error('kegiatan')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="catatan" class="label">Catatan</label>
            <textarea id="catatan" name="catatan" rows="2" class="input" placeholder="Kendala, siswa yang perlu perhatian, dll.">{{ old('catatan', $jurnal?->catatan) }}</textarea>
        </div>
    </div>
    <div class="mt-8 flex gap-3 border-t border-slate-100 pt-6">
        <button class="btn btn-primary">Simpan Jurnal</button>
        <a href="{{ route('absensi.show', $absensi) }}" class="btn btn-light">Lihat Absensi</a>
    </div>
</form>
@endsection
