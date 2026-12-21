@php
    $copy = ui('hospitals');
    $place = "{$hospital->address}, {$hospital->area}, {$hospital->city}";
    $mapQuery = rawurlencode("{$hospital->name}, {$hospital->area}, {$hospital->city}, Bangladesh");
    $facts = [['bed-double', ui('hospitals.beds', ['count' => ui_number((int) $hospital->beds)])], ['calendar', ui('hospitals.est', ['year' => (string) $hospital->established])]];
    $link = 'inline-flex items-center gap-2 text-slate-800 hover:text-brand-700';
@endphp

<x-layouts.public>
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <a href="{{ locale_route('hospitals.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-brand-700">
            <x-lucide-arrow-left class="h-4 w-4" />
            {{ $copy['backToList'] }}
        </a>

        <header class="mt-6">
            <span class="rounded-md bg-brand-50 px-2.5 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.1em] text-brand-700">{{ $hospital->ownership === 'Government' ? $copy['government'] : $copy['private'] }}</span>
            <h1 class="mt-4 max-w-4xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $hospital->name }}</h1>
            <ul class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600">
                <li class="flex items-center gap-2"><x-lucide-map-pin class="h-4 w-4 text-brand-600" />{{ $hospital->area }}, {{ $hospital->city }}</li>
                @foreach ($facts as [$icon, $text])
                    <li class="flex items-center gap-2"><x-dynamic-component :component="'lucide-'.$icon" class="h-4 w-4 text-brand-600" />{{ $text }}</li>
                @endforeach
            </ul>
        </header>

        <div class="mt-10 grid gap-10 lg:grid-cols-[1.4fr_1fr]">
            <div>
                <h2 class="font-display text-2xl font-bold text-slate-900">{{ $copy['about'] }}</h2>
                <div class="article-body article-body-compact mt-3 max-w-2xl break-words">{!! $hospital->about_html !!}</div>

                <h2 class="mt-10 font-display text-2xl font-bold text-slate-900">{{ $copy['departments'] }}</h2>
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($hospital->departments as $department)
                        <li class="rounded-md border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700">{{ ui_label('specialties', $department) }}</li>
                    @endforeach
                </ul>
            </div>

            <aside class="space-y-5">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <iframe title="{{ $copy['location'] }}: {{ $hospital->name }}" src="https://maps.google.com/maps?q={{ $mapQuery }}&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-56 w-full border-0"></iframe>
                    <dl class="space-y-4 p-5 text-sm">
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['address'] }}</dt>
                            <dd class="mt-1 text-slate-800">{{ $place }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['phone'] }}</dt>
                            <dd class="mt-1"><a href="tel:{{ preg_replace('/\s+/', '', $hospital->phone) }}" class="{{ $link }}"><x-lucide-phone class="h-4 w-4 text-slate-400" />{{ $hospital->phone }}</a></dd>
                        </div>
                        @if ($hospital->emergency_phone)
                            <div>
                                <dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['emergency'] }}</dt>
                                <dd class="mt-1"><a href="tel:{{ $hospital->emergency_phone }}" class="{{ $link }}"><x-lucide-siren class="h-4 w-4 text-slate-400" />{{ $hospital->emergency_phone }}</a></dd>
                            </div>
                        @endif
                        @if ($hospital->website)
                            <div>
                                <dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['website'] }}</dt>
                                <dd class="mt-1"><a href="{{ $hospital->website }}" target="_blank" rel="noopener noreferrer" class="{{ $link }}"><x-lucide-external-link class="h-4 w-4 text-slate-400" />{{ preg_replace('#^https?://#', '', $hospital->website) }}</a></dd>
                            </div>
                        @endif
                    </dl>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-2 border-t border-slate-200 px-5 py-3 text-sm font-medium text-brand-700 hover:bg-brand-50">
                        <x-lucide-map-pin class="h-4 w-4" />
                        {{ $copy['openInMaps'] }}
                    </a>
                </div>
            </aside>
        </div>

        @if (! empty($organization))
            <div class="mt-12 divide-y divide-slate-200 border-t border-slate-200">
                <p class="inline-flex items-center gap-1.5 pt-6 text-sm font-medium text-brand-700"><x-lucide-badge-check class="h-4 w-4" />{{ __('organizations::messages.public.verified') }}</p>
                @include('organizations::partials.sections', ['view' => $organization, 'skip' => ['doctors', 'about', 'contact']])
            </div>
        @endif

        <section class="mt-16">
            <h2 class="font-display text-3xl font-bold tracking-tight text-slate-900">{{ ui('hospitals.doctorsHere', ['name' => $hospital->name]) }}</h2>
            @if ($doctors)
                <p class="mt-2 text-base text-slate-600">{{ $copy['doctorsHereText'] }}</p>
                <div class="mt-8" x-data="{ visible: 8 }">
                    <div class="grid gap-5 lg:grid-cols-2">
                        @foreach ($doctors as $index => $doctor)
                            <div x-show="{{ $index }} < visible" @if ($index >= 8) x-cloak @endif class="contents"><x-doctor.card :doctor="$doctor" /></div>
                        @endforeach
                    </div>
                    @if (count($doctors) > 8)
                        <div x-show="visible < {{ count($doctors) }}" class="mt-6 flex justify-center">
                            <button type="button" @click="visible += 8" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700"><x-lucide-chevron-down class="h-4 w-4" />{{ ui('common.viewMore') }}<span class="text-slate-400">(<span x-text="Math.max(0, {{ count($doctors) }} - visible)"></span>)</span></button>
                        </div>
                    @endif
                </div>
            @else
                <div class="mt-6 border-y border-slate-200 py-14">
                    <p class="font-display text-2xl font-bold text-slate-900">{{ $copy['noDoctors'] }}</p>
                    <p class="mt-2 max-w-md text-base text-slate-600">{{ $copy['noDoctorsText'] }}</p>
                </div>
            @endif
        </section>
    </div>
</x-layouts.public>
