@php
    $t = fn (string $key, array $replace = []) => __("organizations::messages.public.{$key}", $replace);
    $control = 'h-11 rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
@endphp

<x-layouts.public>
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <h1 class="max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $t('directory_title') }}</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">{{ $t('directory_lead') }}</p>

        <form method="GET" action="{{ locale_route('organizations.index') }}" class="mt-8 flex flex-wrap gap-2">
            <label class="sr-only" for="org-q">{{ $t('search') }}</label>
            <input id="org-q" name="q" value="{{ $search }}" placeholder="{{ $t('search') }}" class="{{ $control }} min-w-0 flex-1 sm:max-w-sm">
            <label class="sr-only" for="org-type">{{ $t('all_types') }}</label>
            <select id="org-type" name="type" class="{{ $control }}">
                <option value="">{{ $t('all_types') }}</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" class="h-11">{{ $t('filter') }}</x-ui.button>
        </form>

        @if ($organizations->isEmpty())
            <p class="mt-12 border-y border-slate-200 py-14 text-base text-slate-600">{{ $t('no_results') }}</p>
        @else
            <ul class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($organizations as $organization)
                    <li>
                        <a href="{{ $organization['url'] }}" class="group flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white transition-colors hover:border-brand-300">
                            <div class="relative aspect-[16/7] bg-slate-100">
                                @if ($organization['cover'])<img src="{{ $organization['cover'] }}" alt="" loading="lazy" class="h-full w-full object-cover">@endif
                                @if ($organization['logo'])<img src="{{ $organization['logo'] }}" alt="" loading="lazy" class="absolute bottom-3 left-4 h-12 w-12 rounded-lg bg-white object-contain p-1 shadow-sm">@endif
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-brand-700">{{ $organization['type'] }}</p>
                                <p class="mt-1.5 font-display text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $organization['name'] }}</p>
                                @if ($organization['tagline'])<p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $organization['tagline'] }}</p>@endif
                                <p class="mt-auto flex flex-wrap gap-x-4 gap-y-1 pt-4 text-sm text-slate-500">
                                    @if ($organization['area'])<span class="inline-flex items-center gap-1.5"><x-lucide-map-pin class="h-4 w-4" />{{ $organization['area'] }}</span>@endif
                                    @if ($organization['doctors'])<span class="inline-flex items-center gap-1.5"><x-lucide-stethoscope class="h-4 w-4" />{{ $t('doctors_count', ['count' => ui_number($organization['doctors'])]) }}</span>@endif
                                </p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-10">{{ $organizations->links() }}</div>
        @endif

        <div class="mt-16 flex flex-col items-start justify-between gap-4 rounded-xl bg-brand-50 p-6 sm:flex-row sm:items-center">
            <p class="font-display text-lg font-bold text-slate-900">{{ $t('list_yours') }}</p>
            <x-ui.button :href="locale_route('organizations.apply')">{{ $t('list_yours_cta') }}</x-ui.button>
        </div>
    </div>
</x-layouts.public>
