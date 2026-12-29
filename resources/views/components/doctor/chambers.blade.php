@props(['chambers'])

@php
    $copy = ui('doctorSite.chambers');
    $count = count($chambers);
    $name = fn (array $c) => $c['hospitalUrl']
        ? '<a href="'.e($c['hospitalUrl']).'" class="hover:text-brand-700">'.e($c['name']).'</a>'
        : e($c['name']);
    $pill = 'rounded bg-brand-50 px-2 py-0.5 text-[0.6875rem] font-bold uppercase tracking-[0.07em] text-brand-700';
    $primary = 'inline-flex h-11 items-center justify-center gap-2 rounded-md bg-brand-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-brand-700 sm:px-6';
    $secondary = 'inline-flex h-11 items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-900 transition-colors hover:border-brand-300 hover:bg-brand-50 sm:px-6';
    $note = 'rounded-[10px] bg-slate-50 px-3.5 py-3 text-sm leading-6 text-slate-700';
    $textLink = 'inline-flex items-center gap-2 text-sm text-slate-700 hover:text-brand-700 max-lg:min-h-11';
    $state = [
        'today' => null,
        'open' => 0,
        'labels' => ['today' => $copy['today'], 'tomorrow' => $copy['tomorrow']],
        'all' => collect($chambers)->keyBy('id')->map(fn (array $c) => ['weekly' => $c['weekly']])->all(),
    ];
@endphp

<div x-data="{
        today: ['saturday','sunday','monday','tuesday','wednesday','thursday','friday'][(new Date().getDay() + 1) % 7],
        open: 0,
        labels: @js($state['labels']),
        all: @js($state['all']),
        next(id) {
            const week = this.all[id]?.weekly ?? [];
            const start = week.findIndex((d) => d.day === this.today);
            for (let i = 0; i < 7; i++) {
                const d = week[(start + i) % 7];
                if (d && d.on) return { label: i === 0 ? this.labels.today : (i === 1 ? this.labels.tomorrow : d.long), hours: d.fromShort + ' – ' + d.toShort };
            }
            return null;
        },
    }">
    @if ($count === 1)
        @php($c = $chambers[0])
        <article class="grid overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
            <div class="min-w-0 p-5 sm:p-8">
                @if ($c['hospital'])<span class="{{ $pill }}">{{ $copy['hospital'] }}</span>@endif
                <h3 class="mt-2 font-display text-2xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[1.75rem]">{!! $name($c) !!}</h3>
                <p class="mt-1 text-sm leading-6 text-slate-500">{{ $c['place'] }}</p>
                <div class="mt-5"><x-doctor.chamber.facts :c="$c" /></div>
                <div class="mt-6">
                    <span class="mb-2.5 block text-[0.6875rem] font-bold uppercase tracking-[0.08em] text-slate-500">{{ $copy['weekly'] }}</span>
                    @if ($c['hoursNote'])<p class="{{ $note }}">{{ $c['hoursNote'] }}</p>@else<x-doctor.chamber.week :c="$c" />@endif
                </div>
                <div class="mt-6 flex flex-wrap gap-2.5">
                    @if ($c['book'])<a href="{{ $c['book'] }}" class="{{ $primary }} max-sm:flex-1"><x-lucide-calendar-days class="h-4 w-4" />{{ $copy['book'] }}</a>@endif
                    @if ($c['phone'])<a href="tel:{{ $c['tel'] }}" class="{{ $c['callFirst'] ? $primary : $secondary }} max-sm:flex-1"><x-lucide-phone class="h-4 w-4" />{{ $copy['call'] }}</a>@endif
                </div>
            </div>
            <x-doctor.chamber.map :c="$c" class="min-h-64 border-t border-slate-100 md:min-h-full md:border-l md:border-t-0" />
        </article>
    @elseif ($count === 2)
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($chambers as $index => $c)
                <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <x-doctor.chamber.map :c="$c" class="h-[9.5rem] border-b border-slate-100">
                        <span class="absolute left-3 top-3 inline-flex h-7 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 text-xs font-bold text-slate-700 shadow-lg"><x-lucide-map-pin class="h-3.5 w-3.5" />{{ ui('doctorSite.chambers.chamberN', ['n' => ui_number($index + 1)]) }}</span>
                    </x-doctor.chamber.map>
                    <div class="flex flex-1 flex-col p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                @if ($c['hospital'])<span class="{{ $pill }}">{{ $copy['hospital'] }}</span>@endif
                                <h3 class="mt-2 font-display text-[1.1875rem] font-bold leading-tight tracking-tight text-slate-900">{!! $name($c) !!}</h3>
                                <p class="mt-1 text-sm leading-6 text-slate-500">{{ $c['place'] }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                @if ($c['fee'] !== null)
                                    <b class="block text-[1.375rem] font-bold leading-tight tracking-tight text-slate-900">{{ $c['fee'] }}</b>
                                    <small class="text-xs text-slate-500">{{ $copy['perVisit'] }}</small>
                                @endif
                            </div>
                        </div>
                        @if ($c['hoursNote'])
                            <p class="mt-3.5 {{ $note }}">{{ $c['hoursNote'] }}</p>
                        @else
                            <div class="mt-3.5"><x-doctor.chamber.dots :c="$c" /></div>
                            <div class="mt-2.5"><x-doctor.chamber.hours :c="$c" /></div>
                        @endif
                        <div class="mt-auto pt-4">
                            @if ($c['book'])<a href="{{ $c['book'] }}" class="{{ $primary }} w-full"><x-lucide-calendar-days class="h-4 w-4" />{{ $copy['bookHere'] }}</a>@endif
                            @if ($c['callFirst'] && $c['phone'])<a href="tel:{{ $c['tel'] }}" class="{{ $primary }} w-full"><x-lucide-phone class="h-4 w-4" />{{ $copy['call'] }}</a>@endif
                            <div class="mt-3 flex flex-wrap justify-center gap-x-5 gap-y-1.5">
                                @if ($c['phone'])<a href="tel:{{ $c['tel'] }}" class="{{ $textLink }}"><x-lucide-phone class="h-4 w-4 text-slate-400" />{{ $c['phone'] }}</a>@endif
                                <a href="{{ $c['directions'] }}" target="_blank" rel="noopener noreferrer" class="{{ $textLink }}"><x-lucide-navigation class="h-4 w-4 text-slate-400" />{{ $copy['directions'] }}</a>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="flex flex-col gap-2.5">
            @foreach ($chambers as $index => $c)
                <article class="overflow-hidden rounded-[0.875rem] border bg-white transition-colors" :class="open === {{ $index }} ? 'border-brand-300 shadow-sm' : 'border-slate-200'">
                    <div @click="open = open === {{ $index }} ? -1 : {{ $index }}" class="group grid cursor-pointer grid-cols-[auto_minmax(0,1fr)_auto_auto] items-center gap-x-3 gap-y-2.5 px-3.5 py-4 sm:gap-x-4 sm:px-5">
                        <span class="grid h-[1.875rem] w-[1.875rem] place-items-center rounded-full text-[0.8125rem] font-bold" :class="open === {{ $index }} ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700'">{{ ui_number($index + 1) }}</span>
                        <span class="min-w-0">
                            <span class="block text-base font-bold text-slate-900 group-hover:text-brand-700">{{ $c['name'] }}</span>
                            <span class="block text-[0.8125rem] text-slate-500">{{ $c['short'] }}</span>
                        </span>
                        <span class="text-right text-base font-bold text-slate-900">@if ($c['fee'] !== null){{ $c['fee'] }}<small class="block text-[0.6875rem] font-medium text-slate-500">{{ $copy['perVisit'] }}</small>@endif</span>
                        <button type="button" :aria-expanded="open === {{ $index }}" :aria-label="open === {{ $index }} ? @js($copy['hideDetails']) : @js($copy['viewDetails'])" :title="open === {{ $index }} ? @js($copy['hideDetails']) : @js($copy['viewDetails'])" aria-label="{{ $copy['viewDetails'] }}" aria-controls="chamber-panel-{{ $c['id'] }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border transition-colors hover:border-brand-300 hover:text-brand-700" :class="open === {{ $index }} ? 'border-brand-300 bg-brand-50 text-brand-700' : 'border-slate-200 bg-white text-slate-700'">
                            <x-lucide-chevron-down class="h-4 w-4 transition-transform" ::class="open === {{ $index }} && 'rotate-180'" />
                        </button>
                        <div x-show="open !== {{ $index }}" class="col-span-4 flex flex-wrap gap-2 sm:col-span-3 sm:col-start-2">
                            @if ($c['phone'])
                                <a href="tel:{{ $c['tel'] }}" @click.stop class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-slate-100 px-3 py-1 text-[0.8125rem] text-slate-700 hover:bg-brand-50 sm:min-h-8 hover:text-brand-700"><x-lucide-phone class="h-3.5 w-3.5 text-slate-500" />{{ $c['phone'] }}</a>
                            @endif
                            @foreach ($c['groups'] as $g)
                                <span class="inline-flex min-h-8 cursor-auto items-center gap-2 rounded-lg px-3 py-1 text-[0.8125rem]" :class="{{ \Illuminate\Support\Js::from($g['days']) }}.includes(today) ? 'bg-brand-50 text-brand-800' : 'bg-slate-100 text-slate-700'">
                                    <x-lucide-calendar-days class="h-3.5 w-3.5 text-slate-500" />
                                    <b class="font-bold text-slate-900">{{ $g['label'] }}</b>
                                    <span>{{ $g['hours'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div x-show="open === {{ $index }}" x-cloak id="chamber-panel-{{ $c['id'] }}" class="grid border-t border-slate-100 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
                        <div class="min-w-0 p-4 sm:p-6">
                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                @if ($c['hospital'])
                                    @if ($c['hospitalUrl'])<a href="{{ $c['hospitalUrl'] }}" class="{{ $pill }}">{{ $copy['hospital'] }}</a>@else<span class="{{ $pill }}">{{ $copy['hospital'] }}</span>@endif
                                @endif
                                <span class="inline-flex items-center gap-1.5 text-sm text-slate-500"><x-lucide-map-pin class="h-3.5 w-3.5 text-slate-400" />{{ $c['place'] }}</span>
                            </div>
                            <div class="mt-3.5"><x-doctor.chamber.facts :c="$c" compact /></div>
                            <div class="mt-4">
                                <span class="mb-2 block text-[0.6875rem] font-bold uppercase tracking-[0.08em] text-slate-500">{{ $copy['weekly'] }}</span>
                                @if ($c['hoursNote'])<p class="{{ $note }}">{{ $c['hoursNote'] }}</p>@else<x-doctor.chamber.week :c="$c" compact />@endif
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2.5">
                                @if ($c['book'])<a href="{{ $c['book'] }}" class="{{ $primary }} max-sm:flex-1"><x-lucide-calendar-days class="h-4 w-4" />{{ $copy['book'] }}</a>@endif
                                @if ($c['phone'])<a href="tel:{{ $c['tel'] }}" class="{{ $c['callFirst'] ? $primary : $secondary }} max-sm:flex-1"><x-lucide-phone class="h-4 w-4" />{{ $copy['call'] }}</a>@endif
                            </div>
                        </div>
                        <x-doctor.chamber.map :c="$c" class="min-h-56 border-t border-slate-100 md:min-h-full md:border-l md:border-t-0" />
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
