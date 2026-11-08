@props(['c'])

<div class="grid grid-cols-7 gap-1" aria-hidden="true">
    @foreach ($c['weekly'] as $d)
        <div :class="today === '{{ $d['day'] }}' && 'ring-2 ring-inset ring-brand-600'" class="flex flex-col items-center gap-1.5 rounded-[10px] px-0.5 pb-2 pt-1.5 text-[0.6rem] sm:text-[0.65rem] {{ $d['on'] ? 'bg-brand-50' : 'border border-dashed border-slate-200' }}">
            <span class="font-bold uppercase {{ $d['on'] ? 'text-brand-700' : 'text-slate-500' }}">{{ $d['label'] }}</span>
            <i class="h-1.5 w-1.5 rounded-full {{ $d['on'] ? 'bg-brand-600' : 'bg-slate-200' }}"></i>
        </div>
    @endforeach
</div>
