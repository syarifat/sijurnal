@extends('layouts.app')
@section('title', 'Alat Ajar')
@section('subtitle', 'Dokumen yang wajib diupload untuk tahun ajaran '.($ta?->nama ?? '—').'. Upload ulang akan mengganti file lama.')

@section('content')
<div class="space-y-3">
    @forelse ($alatList as $a)
        @php $u = $upload[$a->id] ?? null; @endphp
        <div class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5" data-url="{{ route('alat-ajar.url', $a) }}" data-simpan="{{ route('alat-ajar.simpan', $a) }}">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-semibold text-slate-900">{{ $a->nama }}</p>
                    <span class="badge bg-slate-100 text-slate-700">{{ \App\Models\AlatAjar::BERLAKU[$a->berlaku] ?? $a->berlaku }}</span>
                    @if ($u)
                        <span class="badge bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">Sudah diupload</span>
                    @else
                        <span class="badge bg-amber-50 text-amber-700 ring-1 ring-amber-200">Belum diupload</span>
                    @endif
                </div>
                @if ($a->keterangan)<p class="mt-1 text-sm text-slate-600">{{ $a->keterangan }}</p>@endif
                @if ($a->batas)
                    <p @class(['mt-1 text-sm', 'font-medium text-rose-600' => ! $u && $a->batas->isPast() && ! $a->batas->isToday(), 'text-slate-500' => $u || ! $a->batas->isPast() || $a->batas->isToday()])>Batas: {{ $a->batas->translatedFormat('d M Y') }}</p>
                @endif
                @if ($u)
                    <p class="mt-1 text-sm text-slate-500">
                        <a href="{{ route('alat-ajar.unduh', $u) }}" class="font-medium text-brand-700 hover:underline">{{ $u->nama_file }}</a>
                        · {{ $u->ukuranLabel() }} · {{ $u->updated_at->translatedFormat('d M Y H:i') }}
                    </p>
                @endif
                <p class="upload-info mt-1 hidden text-sm" role="status"></p>
            </div>
            <label class="btn btn-sm {{ $u ? 'btn-light' : 'btn-primary' }} cursor-pointer">
                @include('partials.icon', ['name' => 'upload', 'class' => 'size-4']) {{ $u ? 'Ganti file' : 'Upload file' }}
                <input type="file" class="sr-only" accept="{{ collect(\App\Models\AlatAjar::EKSTENSI)->map(fn ($e) => '.'.$e)->join(',') }}" onchange="uploadAlat(this)">
            </label>
        </div>
    @empty
        <div class="card px-6 py-14 text-center">
            <p class="font-semibold text-slate-900">Belum ada alat ajar</p>
            <p class="mt-1 text-sm text-slate-500">Admin belum menentukan dokumen yang harus diupload untuk tahun ajaran ini.</p>
        </div>
    @endforelse
</div>
<p class="mt-4 text-xs text-slate-500">Format: {{ strtoupper(implode(', ', \App\Models\AlatAjar::EKSTENSI)) }} · maksimal {{ \App\Models\AlatAjar::MAKS_MB }} MB per file.</p>

<script>
    // Alur upload: minta URL ke server → kirim file langsung ke penyimpanan → catat di server.
    async function uploadAlat(input) {
        const file = input.files[0];
        if (!file) return;
        const box = input.closest('[data-url]');
        const info = box.querySelector('.upload-info');
        const tampil = (teks, gagal = false) => {
            info.textContent = teks;
            info.classList.remove('hidden');
            info.classList.toggle('text-rose-600', gagal);
            info.classList.toggle('text-slate-600', !gagal);
        };
        const token = document.querySelector('meta[name=csrf-token]').content;
        const kirim = async (url, body) => {
            const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(body) });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Terjadi kesalahan. Coba lagi.'));
            return j;
        };
        const put = (url, headers, progres) => new Promise((ok, gagal) => {
            const x = new XMLHttpRequest();
            x.open('PUT', url);
            Object.entries(headers).forEach(([k, v]) => x.setRequestHeader(k, v));
            x.upload.onprogress = e => e.lengthComputable && progres(Math.round(e.loaded / e.total * 100));
            x.onload = () => x.status < 300 ? ok() : gagal(new Error(`Upload gagal (${x.status}). Coba lagi.`));
            x.onerror = () => gagal(new Error('Upload gagal. Periksa koneksi internet.'));
            x.send(file);
        });

        input.disabled = true;
        try {
            tampil('Menyiapkan upload…');
            const u = await kirim(box.dataset.url, { nama_file: file.name, ukuran: file.size });
            await put(u.url, u.headers, p => tampil(`Mengupload ${file.name}… ${p}%`));
            tampil('Menyimpan…');
            await kirim(box.dataset.simpan, { key: u.key, nama_file: file.name });
            location.reload();
        } catch (e) {
            tampil(e.message, true);
            input.value = '';
            input.disabled = false;
        }
    }
</script>
@endsection
