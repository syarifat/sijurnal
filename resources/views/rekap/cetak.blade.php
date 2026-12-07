<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $tabel['judul'] }} · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css'])
    <style>@page { size: A4 landscape; margin: 12mm; }</style>
</head>
<body class="bg-white p-8 font-sans text-[12px] text-slate-900 print:p-0" onload="window.print()">
    <div class="mb-4 flex items-start justify-between gap-4 border-b-2 border-slate-900 pb-3">
        <div>
            <h1 class="text-lg font-bold">{{ $tabel['judul'] }}</h1>
            <p class="text-slate-600">{{ $tabel['subjudul'] }}</p>
        </div>
        <button onclick="window.print()" class="btn btn-primary btn-sm print:hidden">Cetak / Simpan PDF</button>
    </div>
    <table class="w-full border-collapse">
        <thead>
            <tr>@foreach ($tabel['kolom'] as $k)<th class="border border-slate-400 bg-slate-100 px-2 py-1.5 text-left font-semibold">{{ $k }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse ($tabel['baris'] as $baris)
                <tr class="break-inside-avoid">
                    @foreach ($baris as $j => $v)
                        <td @class(['border border-slate-400 px-2 py-1 align-top', 'text-right tabular-nums' => is_int($v) || is_float($v), 'whitespace-pre-line' => is_string($v)])>@include('rekap._nilai', ['kolom' => $tabel['kolom'][$j]])</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($tabel['kolom']) }}" class="border border-slate-400 px-2 py-6 text-center text-slate-500">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="mt-4 text-right text-slate-500">Dicetak {{ now()->translatedFormat('d F Y H:i') }} · {{ config('app.name') }}</p>
</body>
</html>
