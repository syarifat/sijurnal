<div class="card p-5">
    <div class="flex items-center justify-between">
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        <span class="grid size-9 place-items-center rounded-xl {{ $tone }}">@include('partials.icon', ['name' => $icon])</span>
    </div>
    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ $value }}</p>
</div>
