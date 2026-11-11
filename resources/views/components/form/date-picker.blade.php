@props([
    'model',
    'placeholder' => 'Pick a date',
    'disabledWhen' => '() => false',
    'min' => 'null',
    'max' => 'null',
    'invalid' => 'false',
    'previous' => 'Previous',
    'next' => 'Next',
    'disablePast' => true,
])

@php
    $nav = 'inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 disabled:pointer-events-none disabled:opacity-30';
    $label = 'rounded px-1.5 py-0.5 text-sm font-semibold text-slate-900 transition-colors hover:bg-slate-100';
    $option = 'flex h-10 items-center justify-center rounded-md text-sm transition-colors disabled:cursor-not-allowed disabled:text-slate-300';
@endphp

<div
    x-data="datePicker({ get: () => {{ $model }}, set: (value) => { {{ $model }} = value }, isDisabled: {{ $disabledWhen }}, min: () => {{ $min }}, max: () => {{ $max }}, disablePast: @js($disablePast) })"
    @keydown.escape="close()"
    @click.outside="close()"
    {{ $attributes->class(['relative']) }}
>
    <button
        type="button"
        @click="toggle()"
        aria-haspopup="dialog"
        x-bind:aria-expanded="open"
        x-bind:aria-invalid="{{ $invalid }}"
        class="flex h-11 w-full items-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-left text-sm transition-colors focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 aria-invalid:border-rose-400"
    >
        <x-lucide-calendar class="h-4 w-4 shrink-0 text-slate-400" />
        <span class="flex-1 truncate" x-bind:class="display ? 'text-slate-900' : 'text-slate-400'" x-text="display || @js($placeholder)"></span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.100ms
        role="dialog"
        aria-label="{{ $placeholder }}"
        class="absolute left-0 top-full z-40 mt-1 w-[19rem] max-w-[calc(100vw-2rem)] rounded-lg border border-slate-200 bg-white p-3 shadow-lg"
    >
        <div class="mb-2 flex items-center justify-between">
            <button type="button" @click="previous()" x-bind:disabled="! canGoBack" aria-label="{{ $previous }}" class="{{ $nav }}"><x-lucide-chevron-left class="h-4 w-4" /></button>
            <div class="flex items-center gap-0.5">
                <template x-if="panel === 'days'">
                    <div class="flex items-center gap-0.5">
                        <button type="button" class="{{ $label }}" @click="panel = 'months'" x-text="monthName"></button>
                        <button type="button" class="{{ $label }}" @click="panel = 'years'" x-text="yearLabel"></button>
                    </div>
                </template>
                <template x-if="panel === 'months'">
                    <button type="button" class="{{ $label }}" @click="panel = 'years'" x-text="yearLabel"></button>
                </template>
                <template x-if="panel === 'years'">
                    <span class="px-1.5 text-sm font-semibold text-slate-900" x-text="yearRange"></span>
                </template>
            </div>
            <button type="button" @click="next()" x-bind:disabled="! canGoForward" aria-label="{{ $next }}" class="{{ $nav }}"><x-lucide-chevron-right class="h-4 w-4" /></button>
        </div>

        <div x-show="panel === 'days'" class="grid grid-cols-7 gap-0.5">
            <template x-for="weekday in weekdays" :key="weekday">
                <div class="flex h-7 items-center justify-center text-[10px] font-semibold uppercase text-slate-500" x-text="weekday"></div>
            </template>
            <template x-for="cell in cells" :key="cell.ymd">
                <button
                    type="button"
                    x-bind:disabled="cell.disabled"
                    @click="pickDay(cell)"
                    x-bind:aria-label="cell.aria"
                    x-bind:aria-pressed="cell.selected"
                    x-bind:class="{
                        'bg-brand-600 font-semibold text-white hover:bg-brand-700': cell.selected,
                        'cursor-not-allowed text-slate-300': cell.disabled && ! cell.selected,
                        'text-slate-400 hover:bg-slate-100': ! cell.disabled && ! cell.selected && cell.outside,
                        'text-slate-900 hover:bg-brand-50': ! cell.disabled && ! cell.selected && ! cell.outside,
                        'ring-1 ring-inset ring-brand-500/50': cell.today && ! cell.selected,
                    }"
                    class="flex h-9 items-center justify-center rounded-md text-sm tabular-nums transition-colors"
                    x-text="cell.label"
                ></button>
            </template>
        </div>

        <div x-show="panel === 'months'" class="grid grid-cols-3 gap-1.5 py-2">
            <template x-for="(name, index) in monthNames" :key="index">
                <button type="button" @click="pickMonth(index)" x-bind:class="index === month ? 'bg-brand-600 font-semibold text-white' : 'text-slate-900 hover:bg-slate-100'" class="{{ $option }}" x-text="name"></button>
            </template>
        </div>

        <div x-show="panel === 'years'" class="grid grid-cols-3 gap-1.5 py-2">
            <template x-for="item in years" :key="item.value">
                <button type="button" x-bind:disabled="item.disabled" @click="pickYear(item.value)" x-bind:class="item.value === year ? 'bg-brand-600 font-semibold text-white' : 'text-slate-900 hover:bg-slate-100'" class="{{ $option }}" x-text="item.label"></button>
            </template>
        </div>
    </div>
</div>
