@extends('layouts.base')
@section('title', 'Masuk')

@section('body')
<div class="grid min-h-full lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-brand-900 lg:block">
        <div class="absolute -left-24 -top-24 size-96 rounded-full bg-brand-600/40 blur-3xl"></div>
        <div class="absolute -bottom-32 right-0 size-[28rem] rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="relative flex h-full flex-col justify-between p-12 text-white">
            <div class="flex items-center gap-3">
                <div class="grid size-10 place-items-center rounded-xl bg-brand-500">@include('partials.icon', ['name' => 'clipboard'])</div>
                <span class="text-lg font-bold">{{ config('app.name') }}</span>
            </div>
            <div class="max-w-md">
                <h2 class="text-4xl font-bold leading-tight">Absensi dan jurnal mengajar dalam satu alur.</h2>
                <p class="mt-4 text-brand-100/80">Pilih kelas, tandai yang tidak hadir, simpan, lalu tulis jurnal. Selesai dalam hitungan menit.</p>
            </div>
            <p class="text-sm text-brand-100/60">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    </div>

    <div class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-8 lg:hidden flex items-center gap-3">
                <div class="grid size-10 place-items-center rounded-xl bg-brand-600 text-white">@include('partials.icon', ['name' => 'clipboard'])</div>
                <span class="text-lg font-bold">{{ config('app.name') }}</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Masuk ke akun</h1>
            <p class="mt-1 text-sm text-slate-500">Gunakan username dan password dari admin sekolah.</p>

            <form method="POST" action="{{ url('/login') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="username" class="label">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" class="input" autocomplete="username" required autofocus>
                    @error('username')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" type="password" name="password" class="input" autocomplete="current-password" required>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"> Ingat saya
                </label>
                <button class="btn btn-primary w-full">Masuk</button>
            </form>
        </div>
    </div>
</div>
@endsection
