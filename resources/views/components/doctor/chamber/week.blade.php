@props(['c', 'compact' => false])

<div class="sm:hidden">
    <x-doctor.chamber.dots :c="$c" />
    <div class="mt-2"><x-doctor.chamber.hours :c="$c" /></div>
</div>

<div class="hidden grid-cols-7 gap-1.5 sm:grid" role="list" aria-label="{{ ui('doctorSite.chambers.weekly') }}">
    @foreach ($c['weekly'] as $d)
        <div role="listitem" :class="today === '{{ $d['day'] }}' && 'ring-2 ring-inset ring-brand-600'"
            class="flex flex-col items-center gap-px rounded-[10px] px-0.5 pb-2.5 pt-2 text-center text-[0.65rem] leading-tight sm:text-xs {{ $compact ? 'min-h-[3.875rem]' : 'min-h-[4.75rem]' }} {{ $d['on'] ? 'bg-brand-50' : 'justify-start border border-dashed border-slate-200 text-slate-400' }}">
            <span class="mb-1 text-[0.6rem] font-bold uppercase tracking-normal sm:text-[0.65rem] sm:tracking-wider {{ $d['on'] ? 'text-brand-700' : 'text-slate-500' }}">{{ $d['label'] }}</span>
            @if ($d['on'])
                <b class="font-bold text-slate-900">{{ $d['fromShort'] }}</b>
                <i class="not-italic text-slate-500">{{ $d['toShort'] }}</i>
            @else
                <span class="text-[0.65rem]">{{ ui('doctorSite.chambers.off') }}</span>
            @endif
        </div>
    @endforeach
</div>
