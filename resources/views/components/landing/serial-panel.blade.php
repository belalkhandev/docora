@props(['panel'])

<div data-reveal {{ $attributes->class('overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10') }}>
    <div class="flex items-center justify-between border-b border-slate-100 bg-paper px-6 py-4">
        <span class="font-display text-base font-bold text-slate-900">{{ $panel['title'] }}</span>
        <span class="text-sm font-semibold text-brand-700">{{ $panel['chamber'] }}</span>
    </div>
    @foreach ($panel['rows'] as $index => $row)
        <div class="flex items-center gap-4 border-b border-slate-100 px-6 py-4 last:border-b-0">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ ui_number($index + 1) }}</span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-slate-900">{{ $row['name'] }}</p>
                <p class="text-xs text-slate-500">{{ $row['time'] }}</p>
            </div>
            <span @class(['rounded-full px-3 py-1 text-xs font-bold', 'bg-brand-100 text-brand-800' => $row['tone'] === 'confirmed', 'bg-accent-100 text-accent-700' => $row['tone'] !== 'confirmed'])>{{ $row['status'] }}</span>
        </div>
    @endforeach
</div>
