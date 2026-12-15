@props(['doctors'])

@php
    $doctors = array_values($doctors);
    $count = count($doctors);
    $deck = $count > 1;
    $copy = ui('home.hero.deck');
    $poses = ['front', 'second', 'third', 'fourth'];
    $card = 'group absolute inset-0 block overflow-hidden rounded-[1.75rem] bg-white shadow-xl shadow-brand-900/15 ring-1 ring-slate-900/5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600';
    $stacked = 'pointer-events-none origin-right transition-[translate,scale,rotate,opacity] duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] data-[pose=front]:pointer-events-auto data-[pose=front]:z-40 data-[pose=second]:z-30 data-[pose=second]:translate-x-[6%] data-[pose=second]:scale-93 data-[pose=second]:opacity-80 data-[pose=third]:z-20 data-[pose=third]:translate-x-[11.5%] data-[pose=third]:scale-86 data-[pose=third]:opacity-55 data-[pose=fourth]:z-10 data-[pose=fourth]:translate-x-[17%] data-[pose=fourth]:scale-79 data-[pose=fourth]:opacity-30 data-[pose=rest]:z-0 data-[pose=rest]:translate-x-[17%] data-[pose=rest]:scale-79 data-[pose=rest]:opacity-0 data-[pose=out]:z-50 data-[pose=out]:-translate-x-[60%] data-[pose=out]:-rotate-6 data-[pose=out]:opacity-0 data-[move=fade]:transition-[opacity] motion-reduce:transition-none';
@endphp

@if ($count > 0)
    <div {{ $attributes->class(['ml-auto w-full', $deck ? 'max-w-[27rem]' : 'max-w-[23rem]']) }}>
        <div @if ($deck) x-data="doctorDeck({ count: {{ $count }} })" role="region" aria-roledescription="carousel" aria-label="{{ $copy['label'] }}" @pointerenter="hover(true)" @pointerleave="hover(false)" @focusin="focus($event)" @focusout="focus($event)" @endif>
            <div @if ($deck) x-ref="cards" @endif @class(['relative isolate aspect-[4/5]', $deck ? 'w-[85.5%]' : 'w-full'])>
                @foreach ($doctors as $doctor)
                    <a
                        href="{{ $doctor->url }}"
                        @if ($deck)
                            data-name="{{ $doctor->name }}"
                            data-pose="{{ $poses[$loop->index] ?? 'rest' }}"
                            @unless ($loop->first) aria-hidden="true" tabindex="-1" @endunless
                            :data-pose="pose({{ $loop->index }})"
                            :data-move="move({{ $loop->index }})"
                            :aria-hidden="current !== {{ $loop->index }}"
                            :tabindex="current === {{ $loop->index }} ? null : -1"
                        @endif
                        @class([$card, $stacked => $deck])
                    >
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="" width="368" height="460" @if ($loop->first) loading="eager" fetchpriority="high" @else loading="lazy" @endif decoding="async" referrerpolicy="no-referrer" class="h-full w-full bg-brand-100 object-cover object-top transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.03] motion-reduce:transition-none">
                        @else
                            <span class="flex h-full w-full items-center justify-center bg-brand-100 pb-24 font-display text-8xl font-bold text-brand-300">{{ $doctor->initials }}</span>
                        @endif
                        <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-brand-700 shadow-sm backdrop-blur">
                            <x-lucide-sparkles class="h-3.5 w-3.5 shrink-0" />{{ $copy['new'] }}
                        </span>
                        <div class="absolute inset-x-2.5 bottom-2.5 rounded-2xl bg-white/70 px-3 py-2.5 shadow-sm ring-1 ring-white/50 backdrop-blur-md">
                            <p class="truncate text-base font-semibold text-slate-900">{{ $doctor->name }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-600">{{ collect([$doctor->specialty->name, $doctor->city])->filter()->implode(' · ') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
