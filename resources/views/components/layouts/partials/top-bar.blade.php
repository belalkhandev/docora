@inject('locales', 'App\Modules\Locale\Services\LocaleService')
@php($other = $locales->other())

<div class="bg-brand-900 text-brand-100">
    <div class="mx-auto flex h-10 max-w-site items-center justify-between gap-4 px-4 text-xs sm:px-6 lg:px-8">
        <p class="inline-flex min-w-0 items-center gap-2">
            <x-lucide-phone class="h-3 w-3 shrink-0" />
            {{ ui('header.emergency') }} <span class="font-semibold text-white">{{ ui_number(999) }}</span>
        </p>
        <div class="flex shrink-0 items-center gap-3">
            {{ $slot }}
            @if ($other)
                <span class="hidden text-brand-300 md:inline" aria-hidden="true">|</span>
                <a href="{{ $locales->switchUrl($other) }}" lang="{{ $other }}" rel="nofollow" aria-label="{{ ui('header.language') }}: {{ config("docora.locales.{$other}.name") }}" class="inline-flex items-center gap-1.5 rounded bg-white/10 px-2.5 py-1 font-semibold text-white transition-colors hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <x-lucide-languages class="h-3.5 w-3.5 shrink-0" />{{ config("docora.locales.{$other}.short") }}
                </a>
            @endif
        </div>
    </div>
</div>
