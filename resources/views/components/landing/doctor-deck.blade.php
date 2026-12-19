@props(['doctors'])

@php
    $doctors = array_values($doctors);
    $count = count($doctors);
    $deck = $count > 1;
    $copy = ui('home.hero.deck');
    $poses = ['front', 'second', 'third', 'fourth'];
    $card = 'group absolute inset-0 block overflow-hidden rounded-[1.75rem] bg-white shadow-xl shadow-brand-900/15 ring-1 ring-slate-900/5';
    $stacked = 'pointer-events-none origin-right transition-[translate,scale,rotate,opacity] duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] data-[pose=front]:pointer-events-auto data-[pose=front]:z-40 data-[pose=second]:z-30 data-[pose=second]:translate-x-[6%] data-[pose=second]:scale-93 data-[pose=second]:opacity-80 data-[pose=third]:z-20 data-[pose=third]:translate-x-[11.5%] data-[pose=third]:scale-86 data-[pose=third]:opacity-55 data-[pose=fourth]:z-10 data-[pose=fourth]:translate-x-[17%] data-[pose=fourth]:scale-79 data-[pose=fourth]:opacity-30 data-[pose=rest]:z-0 data-[pose=rest]:translate-x-[17%] data-[pose=rest]:scale-79 data-[pose=rest]:opacity-0 data-[pose=out]:z-50 data-[pose=out]:-translate-x-[60%] data-[pose=out]:-rotate-6 data-[pose=out]:opacity-0 data-[move=fade]:transition-[opacity] motion-reduce:transition-none';
@endphp

@if ($count > 0)
    <div {{ $attributes->class(['ml-auto w-full', $deck ? 'max-w-[25rem]' : 'max-w-[23rem]']) }}>
        <div @if ($deck) class="transition-transform duration-500 ease-out will-change-transform motion-reduce:transition-none" x-data="doctorDeck({ count: {{ $count }} })" role="region" aria-roledescription="carousel" aria-label="{{ $copy['label'] }}" @pointerenter="hover(true)" @pointerleave="hover(false)" @pointermove="tilt($event)" :style="`transform: perspective(1400px) rotateX(${tiltX}deg) rotateY(${tiltY}deg)`" @focusin="focus($event)" @focusout="focus($event)" @endif>
            <div @if ($deck) x-ref="cards" @endif @class(['relative isolate aspect-[4/5]', $deck ? 'w-[85.5%]' : 'w-full'])>
                @foreach ($doctors as $doctor)
                    <div
                        @if ($deck)
                            data-name="{{ $doctor->name }}"
                            data-pose="{{ $poses[$loop->index] ?? 'rest' }}"
                            @unless ($loop->first) aria-hidden="true" @endunless
                            :data-pose="pose({{ $loop->index }})"
                            :data-move="move({{ $loop->index }})"
                            :aria-hidden="current !== {{ $loop->index }}"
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
                        <a href="{{ $doctor->url }}" @if ($deck && ! $loop->first) tabindex="-1" @endif @if ($deck) :tabindex="current === {{ $loop->index }} ? null : -1" @endif class="group/link absolute inset-x-2.5 bottom-2.5 flex items-center gap-3 rounded-2xl bg-white/55 py-2.5 pl-3 pr-2.5 shadow-sm ring-1 ring-white/50 backdrop-blur-md transition-colors hover:bg-white/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-base font-semibold text-slate-900">{{ $doctor->name }}</span>
                                <span class="mt-0.5 block truncate text-xs text-slate-600">{{ collect([$doctor->specialtyNames(), $doctor->city])->filter()->implode(' · ') }}</span>
                            </span>
                            <span class="flex h-9 w-9 shrink-0 scale-75 items-center justify-center rounded-full bg-brand-600 text-white opacity-0 shadow-sm transition-[opacity,scale,background-color] duration-300 group-hover:scale-100 group-hover:opacity-100 group-hover/link:bg-brand-700 group-focus-visible/link:scale-100 group-focus-visible/link:opacity-100 motion-reduce:transition-none">
                                <x-lucide-arrow-right class="h-4 w-4 transition-transform group-hover/link:translate-x-0.5 motion-reduce:transition-none" />
                                <span class="sr-only">{{ $copy['viewProfile'] }}</span>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
            <div aria-hidden="true" @class(['pointer-events-none relative mt-1.5 aspect-[4/1.3] overflow-hidden rounded-t-[1.75rem] opacity-20 [mask-image:linear-gradient(to_bottom,black,transparent_85%)] motion-reduce:hidden', $deck ? 'w-[85.5%]' : 'w-full'])>
                @foreach ($doctors as $doctor)
                    <div
                        @if ($deck)
                            @unless ($loop->first) style="opacity: 0" @endunless
                            :style="current === {{ $loop->index }} ? 'opacity: 1; transition: opacity 600ms ease 350ms' : 'opacity: 0; transition: none'"
                        @endif
                        class="absolute inset-x-0 top-0 aspect-[4/5] -scale-y-100 overflow-hidden rounded-[1.75rem] bg-white"
                    >
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="h-full w-full bg-brand-100 object-cover object-top">
                        @else
                            <span class="flex h-full w-full items-center justify-center bg-brand-100 pb-24 font-display text-8xl font-bold text-brand-300">{{ $doctor->initials }}</span>
                        @endif
                        <span class="absolute inset-x-2.5 bottom-2.5 block rounded-2xl bg-white/55 py-2.5 pl-3 pr-2.5 ring-1 ring-white/50 backdrop-blur-md">
                            <span class="block truncate text-base font-semibold text-slate-900">{{ $doctor->name }}</span>
                            <span class="mt-0.5 block truncate text-xs text-slate-600">{{ collect([$doctor->specialtyNames(), $doctor->city])->filter()->implode(' · ') }}</span>
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
