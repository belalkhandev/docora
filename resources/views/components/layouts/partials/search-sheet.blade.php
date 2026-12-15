@props(['areas', 'specialties'])

@php
    $focus = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
@endphp

<div x-data="overlay({ minWidth: 768 })" @search-open.window="show($event)" @keydown.escape.window.capture="escape()" @resize.window="resized()" @keydown="trap($event)" class="md:hidden">
    <div x-show="open" x-cloak class="fixed inset-0 z-[75]" role="dialog" aria-modal="true" aria-label="{{ ui('search.sheetTitle') }}">
        <div x-show="open" x-ref="panel" x-transition:enter="transition duration-250 ease-out" x-transition:enter-start="-translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="-translate-y-8 opacity-0" class="absolute inset-0 flex flex-col bg-paper">
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 pl-5 pr-3">
                <p class="font-display text-lg font-bold text-slate-900">{{ ui('search.sheetTitle') }}</p>
                <button x-ref="close" type="button" @click="hide()" aria-label="{{ ui('assistant.close') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-slate-700 transition-colors hover:bg-slate-100 {{ $focus }}">
                    <x-lucide-x class="h-5 w-5" />
                </button>
            </div>
            <div data-lenis-prevent class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-72 pt-5">
                <x-doctor.search-form :areas="$areas" :specialties="$specialties" id="sheet-search" class="bg-white shadow-sm" />
            </div>
        </div>
    </div>
</div>
