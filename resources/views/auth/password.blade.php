@extends('layouts.app')
@section('title', 'Ganti Password')
@section('subtitle', 'Gunakan minimal 6 karakter dan jangan dibagikan ke orang lain.')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="card max-w-xl p-6 sm:p-8">
    @csrf @method('PUT')
    <div class="space-y-5">
        @foreach (['password_lama' => ['Password lama', 'current-password'], 'password' => ['Password baru', 'new-password'], 'password_confirmation' => ['Ulangi password baru', 'new-password']] as $name => [$label, $auto])
            <div>
                <label for="{{ $name }}" class="label">{{ $label }} <span class="text-rose-500">*</span></label>
                <input id="{{ $name }}" type="password" name="{{ $name }}" class="input" autocomplete="{{ $auto }}" required>
                @error($name)<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
    <div class="mt-8 border-t border-slate-100 pt-6">
        <button class="btn btn-primary">Simpan Password</button>
    </div>
</form>
@endsection
