@extends('layouts.app')
@section('title', ($row ? 'Edit ' : 'Tambah ').str_replace('Data ', '', $cfg['title']))

@section('content')
<form method="POST" action="{{ $row ? route('master.update', [$resource, $row->id]) : route('master.store', $resource) }}" class="card max-w-2xl p-6 sm:p-8">
    @csrf
    @if ($row) @method('PUT') @endif
    <div class="space-y-5">
        @foreach ($cfg['fields'] as $name => $f)
            @php
                $type = $f['type'] ?? 'text';
                $default = $f['default'] ?? null;
                $value = old($name, match (true) {
                    $type === 'password' => '',
                    ! $row => is_array($default) ? $default() : $default,
                    $type === 'time' => substr((string) $row->$name, 0, 5),
                    $type === 'date' => substr((string) $row->$name, 0, 10),
                    default => $row->$name,
                });
                $wajib = str_contains($f['rules'], 'required') && ! ($row && $type === 'password');
            @endphp
            <div>
                <label for="{{ $name }}" class="label">{{ $f['label'] }} @if ($wajib)<span class="text-rose-500">*</span>@endif</label>
                @if ($type === 'select')
                    <select id="{{ $name }}" name="{{ $name }}" class="input" @required($wajib)>
                        <option value="">— Pilih —</option>
                        @foreach (\App\Http\Controllers\Admin\MasterController::options($f) as $id => $nama)
                            <option value="{{ $id }}" @selected((string) $value === (string) $id)>{{ $nama }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" class="input" @required($wajib) @if ($type === 'password') autocomplete="new-password" @endif>
                @endif
                @isset($f['hint'])<p class="mt-1.5 text-xs text-slate-500">{{ $f['hint'] }}</p>@endisset
                @error($name)<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
    <div class="mt-8 flex gap-3 border-t border-slate-100 pt-6">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('master.index', $resource) }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
