@extends('layouts.app')
@section('title', 'Import Siswa dari Excel')
@section('subtitle', 'Tambah atau perbarui banyak siswa sekaligus.')
@section('actions')
    <a href="{{ route('master.index', 'siswa') }}" class="btn btn-light">Kembali ke Data Siswa</a>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-5">
    <div class="space-y-6 lg:col-span-3">
        @if ($hasil = session('hasil'))
            <div class="card p-5 sm:p-6" role="status">
                <h2 class="font-semibold text-slate-900">Hasil Import</h2>
                <div class="mt-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
                    @foreach (['ditambah' => ['Ditambah', 'bg-emerald-50 text-emerald-700 ring-emerald-200'], 'diperbarui' => ['Diperbarui', 'bg-sky-50 text-sky-700 ring-sky-200'], 'sama' => ['Tidak berubah', 'bg-slate-50 text-slate-700 ring-slate-200']] as $key => [$label, $cls])
                        <div class="rounded-2xl p-4 ring-1 {{ $cls }}"><p class="text-xs font-medium">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ $hasil[$key] }}</p></div>
                    @endforeach
                    <div class="rounded-2xl bg-rose-50 p-4 text-rose-700 ring-1 ring-rose-200"><p class="text-xs font-medium">Gagal</p><p class="mt-1 text-2xl font-bold">{{ count($hasil['gagal']) }}</p></div>
                </div>
                @if ($hasil['kelasBaru'])
                    <p class="mt-4 text-sm text-slate-600">Kelas baru dibuat otomatis: <span class="font-semibold text-slate-900">{{ implode(', ', $hasil['kelasBaru']) }}</span>. Periksa di Data Kelas kalau ada salah ketik.</p>
                @endif
                @if ($hasil['gagal'])
                    <div class="mt-4 overflow-hidden rounded-xl ring-1 ring-rose-200">
                        <table class="min-w-full divide-y divide-rose-100 text-sm">
                            <thead class="bg-rose-50"><tr><th class="th w-24 text-rose-700">Baris</th><th class="th text-rose-700">Masalah</th></tr></thead>
                            <tbody class="divide-y divide-rose-100">
                                @foreach ($hasil['gagal'] as $g)<tr><td class="td">{{ $g['baris'] }}</td><td class="td">{{ $g['pesan'] }}</td></tr>@endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Baris yang gagal dilewati. Perbaiki di file lalu import ulang; data yang sudah masuk tidak akan dobel.</p>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('siswa.import.store') }}" enctype="multipart/form-data" class="card p-5 sm:p-6">
            @csrf
            <label for="file" class="label">File Excel (.xlsx) atau CSV <span class="text-rose-500">*</span></label>
            <input id="file" type="file" name="file" accept=".xlsx,.csv" required
                   class="block w-full rounded-xl text-sm text-slate-600 ring-1 ring-slate-300 file:mr-4 file:border-0 file:bg-brand-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
            @error('file')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            <p class="mt-2 text-xs text-slate-500">Maksimal 5 MB / 5.000 baris.</p>
            <button class="btn btn-primary mt-6">@include('partials.icon', ['name' => 'upload', 'class' => 'size-4']) Import</button>
        </form>
    </div>

    <div class="card h-fit p-5 sm:p-6 lg:col-span-2">
        <h2 class="font-semibold text-slate-900">Format file</h2>
        <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-600">
            <li>Baris pertama berisi judul kolom: <span class="font-semibold text-slate-800">NIS, Nama, Jenis Kelamin, Kelas</span>.</li>
            <li>Jenis Kelamin diisi <span class="font-semibold text-slate-800">L</span> atau <span class="font-semibold text-slate-800">P</span> (boleh kosong).</li>
            <li>Kelas ditulis persis seperti nama kelas, misal <span class="font-semibold text-slate-800">X TKJ 1</span>. Kelas yang belum ada akan dibuat.</li>
            <li>NIS yang sudah terdaftar akan <span class="font-semibold text-slate-800">diperbarui</span>, jadi bisa dipakai juga untuk memindahkan siswa ke kelas baru.</li>
        </ol>
        <a href="{{ route('siswa.import.template') }}" class="btn btn-light mt-5 w-full">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Unduh Template</a>
    </div>
</div>
@endsection
