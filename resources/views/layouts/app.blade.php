@extends('layouts.base')

@php
    $user = auth()->user();
    $menu = $user->isAdmin()
        ? [
            'Utama' => [['Dashboard', 'dashboard', 'home', 'dashboard'], ['Riwayat Absensi', 'absensi.index', 'history', 'absensi.*']],
            'Laporan' => [
                ['Rekap Kehadiran', 'rekap.kehadiran', 'chart', 'rekap.kehadiran'],
                ['Rekap Jurnal', 'rekap.jurnal', 'book', 'rekap.jurnal'],
                ['Rekap Alat Ajar', 'rekap.alat-ajar', 'upload', 'rekap.alat-ajar'],
            ],
            'Master Data' => [
                ['Tahun Ajaran', ['master.index', 'tahun'], 'calendar', ['tahun', 'naik-kelas.*']],
                ['Data Siswa', ['master.index', 'siswa'], 'users', ['siswa', 'siswa.import*']],
                ['Data Kelas', ['master.index', 'kelas'], 'building', 'kelas'],
                ['Data Guru', ['master.index', 'guru'], 'academic', 'guru'],
                ['Data Mapel', ['master.index', 'mapel'], 'book', 'mapel'],
                ['Jam Pelajaran', ['master.index', 'jam'], 'clock', 'jam'],
                ['Alat Ajar', ['master.index', 'alat'], 'list', ['alat', 'alat-ajar.salin']],
            ],
        ]
        : [
            'Menu' => [
                ['Dashboard', 'dashboard', 'home', 'dashboard'],
                ['Isi Absensi', 'absensi.create', 'check', 'absensi.create'],
                ['Jurnal Mengajar', 'jurnal.index', 'pencil', 'jurnal.*'],
                ['Alat Ajar', 'alat-ajar.index', 'upload', 'alat-ajar.*'],
                ['Riwayat Absensi', 'absensi.index', 'history', ['absensi.index', 'absensi.show', 'absensi.edit']],
            ],
        ];
    // Item aktif: nama route (bisa wildcard) atau, untuk master data, nama resource.
    $aktif = function ($match) use (&$aktif) {
        if (is_array($match)) {
            return collect($match)->contains(fn ($m) => $aktif($m));
        }

        return str_contains($match, '.') || $match === 'dashboard' ? request()->routeIs($match) : request()->route('resource') === $match;
    };
@endphp

@section('body')
<div class="min-h-full">
    {{-- Sidebar --}}
    <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-sm lg:hidden" onclick="toggleSidebar(false)"></div>
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-brand-900 text-brand-100 transition-transform duration-200 lg:translate-x-0">
        <div class="flex h-16 items-center gap-3 px-6">
            <div class="grid size-9 place-items-center rounded-xl bg-brand-500 text-white">@include('partials.icon', ['name' => 'clipboard'])</div>
            <div>
                <p class="text-base font-bold text-white">{{ config('app.name') }}</p>
                <p class="text-xs text-brand-100/70">Absensi &amp; Jurnal Mengajar</p>
            </div>
        </div>
        @if ($ta = \App\Models\TahunAjaran::aktif())
            <p class="mx-6 rounded-lg bg-white/5 px-3 py-2 text-xs text-brand-100/80">TA {{ $ta->nama }} · Semester {{ \App\Models\TahunAjaran::SEMESTER[$ta->semester()] }}</p>
        @endif
        <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-4">
            @foreach ($menu as $grup => $items)
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-brand-100/50">{{ $grup }}</p>
                    <ul class="space-y-1">
                        @foreach ($items as [$label, $route, $icon, $match])
                            @php $on = $aktif($match); @endphp
                            <li>
                                <a href="{{ is_array($route) ? route(...$route) : route($route) }}"
                                   @class(['flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition', 'bg-white/10 text-white' => $on, 'text-brand-100/80 hover:bg-white/5 hover:text-white' => ! $on])
                                   @if ($on) aria-current="page" @endif>
                                    @include('partials.icon', ['name' => $icon])
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3 rounded-xl px-2 py-2">
                <div class="grid size-9 shrink-0 place-items-center rounded-full bg-white/10 text-sm font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ $user->name }}</p>
                    <p class="text-xs capitalize text-brand-100/60">{{ $user->role }}</p>
                </div>
                <a href="{{ route('password.edit') }}" @class(['rounded-lg p-2 hover:bg-white/10 hover:text-white', 'bg-white/10 text-white' => request()->routeIs('password.*'), 'text-brand-100/70' => ! request()->routeIs('password.*')]) title="Ganti password" aria-label="Ganti password">@include('partials.icon', ['name' => 'key'])</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg p-2 text-brand-100/70 hover:bg-white/10 hover:text-white" title="Keluar" aria-label="Keluar">@include('partials.icon', ['name' => 'logout'])</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-72">
        {{-- Topbar mobile --}}
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur lg:hidden">
            <button type="button" onclick="toggleSidebar(true)" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Buka menu">@include('partials.icon', ['name' => 'menu'])</button>
            <p class="font-bold text-slate-900">@yield('title')</p>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">@yield('title')</h1>
                    @hasSection('subtitle')<p class="mt-1 text-sm text-slate-500">@yield('subtitle')</p>@endif
                </div>
                <div class="flex flex-wrap gap-2">@yield('actions')</div>
            </div>

            @foreach (['success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'error' => 'bg-rose-50 text-rose-800 ring-rose-200'] as $key => $cls)
                @if (session($key))
                    <div class="mb-6 rounded-xl px-4 py-3 text-sm font-medium ring-1 {{ $cls }}" role="{{ $key === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</div>
<script>
    function toggleSidebar(open) {
        document.getElementById('sidebar').classList.toggle('-translate-x-full', !open);
        document.getElementById('sidebar-backdrop').classList.toggle('hidden', !open);
    }
</script>
@endsection
