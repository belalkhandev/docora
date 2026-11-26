@props([
    'areas',
    'area' => null,
    'city' => null,
    'areaName' => 'area',
    'cityName' => 'city',
    'parentSelectable' => true,
    'variant' => 'field',
    'label' => null,
    'placeholder' => null,
])

@php
    $placeholder ??= ui('search.allAreas');
    $bar = $variant === 'bar';
    $rows = collect($areas);
    $payload = $rows->map(fn ($item): array => [
        'slug' => $item->slug,
        'name' => $item->name,
        'city' => $item->city,
        'citySlug' => $item->city_slug,
        'count' => ui_number($item->doctors_count),
        'terms' => array_values(array_filter(explode('|', $item->search ?? ''))),
        'cityTerms' => array_values(array_filter(explode('|', $item->city_search ?? ''))),
    ])->values()->all();
    $cityCounts = $rows->groupBy('city_slug')->map(fn ($group) => ui_number($group->sum('doctors_count')))->all();
    $id = 'area-'.\Illuminate\Support\Str::random(6);
@endphp

<div
    x-data="areaPicker({ areas: @js($payload), area: @js($area), city: @js($parentSelectable ? $city : null), parentSelectable: @js($parentSelectable), allText: @js(ui('search.allInCity', ['city' => '{city}'])), cityCounts: @js($cityCounts) })"
    @keydown.escape="open = false"
    @click.outside="open = false"
    {{ $attributes->class('relative') }}
>
    @if ($label)
        <span id="{{ $id }}-label" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</span>
    @endif
    <input type="hidden" name="{{ $areaName }}" :value="area ?? ''" :disabled="! area">
    @if ($parentSelectable && $cityName)
        <input type="hidden" name="{{ $cityName }}" :value="city ?? ''" :disabled="! city">
    @endif

    <button
        x-ref="button"
        type="button"
        @click="toggle()"
        @keydown.arrow-down.prevent="move(1)"
        @keydown.arrow-up.prevent="move(-1)"
        @keydown.enter="if (open) { $event.preventDefault(); choose(); }"
        :aria-expanded="open"
        aria-haspopup="listbox"
        @if ($label) aria-labelledby="{{ $id }}-label" @endif
        @class([
            'flex w-full items-center gap-2 text-left text-sm transition-colors focus:outline-none',
            'h-16 bg-transparent pb-2 pl-[3.75rem] pr-4 pt-7 font-medium focus:bg-brand-50/60 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600 max-md:text-base' => $bar,
            'h-11 rounded-lg border bg-white pl-3 pr-2 focus:ring-2 focus:ring-brand-500/20' => ! $bar,
        ])
        @unless ($bar) :class="open ? 'border-brand-600' : 'border-slate-300 hover:border-slate-400'" @endunless
    >
        @unless ($bar)
            <x-lucide-map-pin class="h-4 w-4 shrink-0 text-brand-700" />
        @endunless
        <span class="min-w-0 flex-1 truncate" :class="label ? 'text-slate-900 {{ $bar ? '' : 'font-medium' }}' : 'text-slate-400 {{ $bar ? 'font-normal' : '' }}'" x-text="label ?? @js($placeholder)"></span>
        <span x-show="area || city" x-cloak role="button" tabindex="-1" @click.stop="pick(null)" aria-label="{{ ui('home.specialties.clear') }}" class="flex h-6 w-6 shrink-0 max-md:h-8 max-md:w-8 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700"><x-lucide-x class="h-4 w-4" /></span>
        <x-lucide-chevron-down class="h-4 w-4 shrink-0 text-slate-400 transition-transform" ::class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="absolute left-0 top-full z-40 mt-1.5 w-full min-w-[17rem] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10">
        <div class="relative border-b border-slate-100 p-2">
            <x-lucide-search class="pointer-events-none absolute left-5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input x-ref="search" x-model="query" @input="active = 0" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="choose()" type="text" autocomplete="off" placeholder="{{ ui('home.specialties.areaSearch') }}" class="h-10 w-full rounded-lg bg-slate-50 pl-9 pr-3 text-sm font-normal max-md:text-base text-slate-900 placeholder:text-slate-400 focus:outline-none">
        </div>
        <ul x-ref="list" data-lenis-prevent role="listbox" class="thin-scroll max-h-72 overflow-y-auto p-1">
            <template x-for="row in rows" :key="row.key">
                <li
                    :role="row.selectable ? 'option' : 'presentation'"
                    :aria-selected="row.selectable ? isSelected(row) : null"
                    :data-active="isActive(row)"
                    @click="row.selectable && pick(row)"
                    @mousemove="row.selectable && (active = choices.findIndex((c) => c.key === row.key))"
                    class="flex items-center justify-between gap-2 rounded-lg px-3 text-sm font-normal"
                    :class="[
                        row.kind === 'city' ? 'mt-1 py-2.5 font-semibold md:py-2' : 'py-2.5 pl-7 md:py-1.5',
                        row.selectable ? 'cursor-pointer' : 'cursor-default',
                        isActive(row) ? 'bg-brand-50 text-brand-700' : (row.kind === 'city' ? 'text-slate-900' : 'text-slate-700'),
                        isSelected(row) && '!font-semibold',
                    ]"
                >
                    <span class="flex min-w-0 flex-1 items-center gap-2">
                        <x-lucide-building-2 x-show="row.kind === 'city'" class="h-3.5 w-3.5 shrink-0 text-brand-600" />
                        <span class="truncate" x-text="row.text"></span>
                    </span>
                    <x-lucide-check x-show="isSelected(row)" class="h-4 w-4 shrink-0 text-brand-600" />
                    <span x-show="! isSelected(row)" class="shrink-0 text-xs tabular-nums text-slate-400" x-text="row.count"></span>
                </li>
            </template>
            <li x-show="rows.length === 0" class="px-3 py-6 text-center text-sm font-normal text-slate-500">{{ ui('home.specialties.areaNone') }}</li>
        </ul>
    </div>
</div>
