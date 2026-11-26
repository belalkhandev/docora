@php
    $t = fn (string $key, array $replace = []) => __("organizations::messages.public.{$key}", $replace);
    $page = $view['page'];
    $org = $view['organization'];
    $location = $page['locations'][0] ?? null;
    $directions = $location ? ($location['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($org['name'].', '.$location['address'].', Bangladesh')) : null;
@endphp

<x-layouts.public>
    @if ($preview)
        <div class="bg-amber-100 px-4 py-2.5 text-center text-sm font-medium text-amber-900">{{ $t('draft') }}</div>
    @endif

    <section class="relative overflow-hidden bg-slate-900 text-white">
        @if ($page['cover'])
            <img src="{{ $page['cover'] }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-40" fetchpriority="high">
        @endif
        <div class="relative mx-auto max-w-site px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
            <a href="{{ locale_route('organizations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-white/80 hover:text-white"><x-lucide-arrow-left class="h-4 w-4" />{{ $t('back') }}</a>
            <div class="mt-6 flex flex-col gap-5 sm:flex-row sm:items-center">
                @if ($org['logo'])
                    <img src="{{ $org['logo'] }}" alt="{{ $org['name'] }}" class="h-20 w-20 shrink-0 rounded-xl bg-white object-contain p-2">
                @endif
                <div>
                    <p class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-[0.14em] text-white/80">
                        {{ $org['type_label'] }}
                        @if ($org['verified'])
                            <span class="inline-flex items-center gap-1 rounded-md bg-white/15 px-2 py-0.5 normal-case tracking-normal"><x-lucide-badge-check class="h-3.5 w-3.5" />{{ $t('verified') }}</span>
                        @endif
                    </p>
                    <h1 class="mt-2 max-w-4xl font-display text-4xl font-bold tracking-tight sm:text-5xl">{{ $org['name'] }}</h1>
                    @if ($page['tagline'])
                        <p class="mt-3 max-w-2xl text-lg text-white/85">{{ $page['tagline'] }}</p>
                    @endif
                </div>
            </div>
            <div class="mt-8 flex flex-wrap gap-3">
                @if ($org['phone'])
                    <a href="tel:{{ preg_replace('/\s+/', '', $org['phone']) }}" class="inline-flex h-11 items-center gap-2 rounded-md bg-white px-5 text-sm font-semibold text-slate-900 hover:bg-brand-50"><x-lucide-phone class="h-4 w-4" />{{ $t('call') }}</a>
                @endif
                @if ($directions)
                    <a href="{{ $directions }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center gap-2 rounded-md border border-white/40 px-5 text-sm font-semibold text-white hover:bg-white/10"><x-lucide-map-pin class="h-4 w-4" />{{ $t('directions') }}</a>
                @endif
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-site divide-y divide-slate-200 px-4 sm:px-6 lg:px-8">
        @include('organizations::partials.sections', ['view' => $view])
    </div>
</x-layouts.public>
