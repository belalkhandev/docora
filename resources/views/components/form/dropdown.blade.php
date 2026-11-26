@props([
    'name' => null,
    'options',
    'value' => null,
    'label' => null,
    'placeholder' => 'Select',
    'searchable' => false,
    'clearable' => false,
    'invalid' => false,
    'variant' => 'field',
    'size' => 'md',
    'searchPlaceholder' => 'Search…',
    'emptyText' => 'Nothing found.',
])

@php
    $items = collect($options)->map(fn ($text, $key): array => ['value' => (string) $key, 'text' => (string) $text])->values()->all();
    $selected = $name !== null ? old($name, $value) : $value;
    $bar = $variant === 'bar';
    $id = 'dd-'.($name ?? \Illuminate\Support\Str::random(6));
@endphp

<div
    x-data="dropdown({ items: @js($items), value: @js($selected !== null && $selected !== '' ? (string) $selected : null), searchable: @js($searchable), clearable: @js($clearable) })"
    x-modelable="value"
    @keydown.escape="open = false"
    @click.outside="open = false"
    {{ $attributes->class('relative') }}
>
    @if ($label)
        <span id="{{ $id }}-label" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</span>
    @endif
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value ?? ''" :disabled="value === null || value === ''">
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
            'flex w-full items-center justify-between gap-2 text-left text-sm transition-colors focus:outline-none',
            'h-16 bg-transparent pb-2 pl-[3.75rem] pr-4 pt-7 font-medium focus:bg-brand-50/60 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600 max-md:text-base' => $bar,
            'rounded-md border bg-white px-3 focus:ring-2 focus:ring-brand-500/20' => ! $bar,
            'h-11' => ! $bar && $size === 'lg',
            'h-10' => ! $bar && $size !== 'lg',
            'border-rose-400' => $invalid && ! $bar,
        ])
        @unless ($bar) :class="open ? 'border-brand-500' : '{{ $invalid ? '' : 'border-slate-200 hover:border-slate-300' }}'" @endunless
    >
        <span class="truncate" :class="current ? 'text-slate-900' : 'text-slate-400 {{ $bar ? 'font-normal' : '' }}'" x-text="current ? current.text : @js($placeholder)"></span>
        <span class="flex shrink-0 items-center gap-1">
            @if ($clearable)
                <span x-show="value" x-cloak role="button" tabindex="-1" @click.stop="pick(null)" aria-label="Clear" class="flex h-5 w-5 items-center max-md:h-8 max-md:w-8 justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-700"><x-lucide-x class="h-3.5 w-3.5" /></span>
            @endif
            <x-lucide-chevron-down class="h-4 w-4 text-slate-400 transition-transform" ::class="open && 'rotate-180'" />
        </span>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="absolute left-0 top-full z-40 mt-1.5 w-full min-w-[12rem] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10">
        @if ($searchable)
            <div class="relative border-b border-slate-100 p-2">
                <x-lucide-search class="pointer-events-none absolute left-5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input x-ref="search" x-model="query" @input="active = 0" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="choose()" type="text" autocomplete="off" placeholder="{{ $searchPlaceholder }}" class="h-9 w-full rounded-lg bg-slate-50 pl-9 pr-3 text-sm font-normal max-md:h-10 max-md:text-base text-slate-900 placeholder:text-slate-400 focus:outline-none">
            </div>
        @endif
        <ul x-ref="list" data-lenis-prevent role="listbox" class="thin-scroll max-h-60 overflow-y-auto p-1">
            <template x-for="(item, index) in filtered" :key="item.value">
                <li role="option" :aria-selected="item.value === value" :data-active="index === active" @click="pick(item)" @mousemove="active = index" class="flex cursor-pointer items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm font-normal md:py-2" :class="[index === active ? 'bg-brand-50 text-brand-700' : 'text-slate-700', item.value === value && '!font-semibold']">
                    <span class="min-w-0 flex-1" x-text="item.text"></span>
                    <x-lucide-check x-show="item.value === value" class="h-4 w-4 shrink-0 text-brand-600" />
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-5 text-center text-sm font-normal text-slate-500">{{ $emptyText }}</li>
        </ul>
    </div>
</div>
