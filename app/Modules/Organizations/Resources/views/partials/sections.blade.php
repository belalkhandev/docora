{{-- Body sections of an organization page. $view comes from OrgPublicPages::view(); $skip lists section keys to leave out. --}}
@php
    $t = fn (string $key, array $replace = []) => __("organizations::messages.public.{$key}", $replace);
    $page = $view['page'];
    $org = $view['organization'];
    $skip ??= [];
    $heading = 'font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl';
    $link = 'inline-flex items-center gap-2 text-slate-800 hover:text-brand-700';
@endphp

@foreach ($view['sections'] as $section)
    @continue(in_array($section, $skip, true))

    @if ($section === 'about' && $page['about'])
        <section id="about" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('about') }}</h2>
            <div class="mt-4 max-w-3xl space-y-4 text-base leading-7 text-slate-600">
                @foreach (preg_split("/\n{2,}/", trim($page['about'])) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
            @if ($page['established'] || $page['beds'] || $page['accreditation'])
                <ul class="mt-5 flex flex-wrap gap-2 text-sm text-slate-700">
                    @if ($page['established'])<li class="rounded-md border border-slate-200 bg-white px-3 py-1.5">{{ $t('established', ['year' => $page['established']]) }}</li>@endif
                    @if ($page['beds'])<li class="rounded-md border border-slate-200 bg-white px-3 py-1.5">{{ $t('beds', ['count' => ui_number((int) $page['beds'])]) }}</li>@endif
                    @if ($page['accreditation'])<li class="rounded-md border border-slate-200 bg-white px-3 py-1.5">{{ $page['accreditation'] }}</li>@endif
                </ul>
            @endif
        </section>
    @elseif ($section === 'services' && $page['services'])
        <section id="services" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('services') }}</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($page['services'] as $service)
                    <li class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="font-semibold text-slate-900">{{ $service['name'] }}</p>
                        @if ($service['description'])<p class="mt-1.5 text-sm leading-6 text-slate-600">{{ $service['description'] }}</p>@endif
                        @if ($service['price'] !== '')<p class="mt-3 text-sm font-medium text-brand-700">{{ $t('from', ['price' => is_numeric($service['price']) ? ui_currency((float) $service['price']) : $service['price']]) }}</p>@endif
                    </li>
                @endforeach
            </ul>
        </section>
    @elseif ($section === 'tests' && $page['tests'])
        <section id="tests" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('tests') }}</h2>
            <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr><th class="px-4 py-3 font-semibold">{{ $t('tests') }}</th><th class="px-4 py-3 font-semibold">{{ $t('sample') }}</th><th class="px-4 py-3 font-semibold">{{ $t('report_time') }}</th><th class="px-4 py-3 text-right font-semibold">{{ $t('price') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($page['tests'] as $test)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $test['name'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $test['sample'] ?: '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $test['report_time'] ?: '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-900">{{ $test['price'] !== '' ? (is_numeric($test['price']) ? ui_currency((float) $test['price']) : $test['price']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @elseif ($section === 'doctors')
        <section id="doctors" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('doctors') }}</h2>
            @if ($view['doctors'])
                <div class="mt-6 grid gap-5 lg:grid-cols-2">
                    @foreach ($view['doctors'] as $doctor)
                        <x-doctor.card :doctor="$doctor" />
                    @endforeach
                </div>
                @if ($view['doctors_total'] > count($view['doctors']))
                    <div class="mt-6 flex justify-center">
                        <a href="{{ locale_route('organizations.doctors', ['organization' => $org['slug']]) }}" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 hover:border-brand-600 hover:text-brand-700">{{ $t('all_doctors', ['count' => ui_number($view['doctors_total'])]) }}<x-lucide-arrow-right class="h-4 w-4" /></a>
                    </div>
                @endif
            @else
                <p class="mt-4 text-base text-slate-600">{{ $t('no_doctors') }}</p>
            @endif
        </section>
    @elseif ($section === 'locations' && $page['locations'])
        <section id="locations" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('locations') }}</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                @foreach ($page['locations'] as $location)
                    @php($map = $location['map_url'] ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim(($location['name'] ?: $org['name']).', '.$location['address'].', Bangladesh')))
                    <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm">
                        <p class="font-semibold text-slate-900">{{ $location['name'] ?: $org['name'] }}</p>
                        <p class="mt-1 text-slate-600">{{ $location['address'] }}@if ($location['area']), {{ $location['area'] }}@endif</p>
                        <dl class="mt-4 space-y-2">
                            @if ($location['phone'])<div class="flex gap-2"><dt class="sr-only">{{ $t('call') }}</dt><dd><a href="tel:{{ preg_replace('/\s+/', '', $location['phone']) }}" class="{{ $link }}"><x-lucide-phone class="h-4 w-4 text-slate-400" />{{ $location['phone'] }}</a></dd></div>@endif
                            @if ($location['emergency_phone'])<div class="flex gap-2"><dt class="sr-only">{{ $t('emergency') }}</dt><dd><a href="tel:{{ preg_replace('/\s+/', '', $location['emergency_phone']) }}" class="{{ $link }}"><x-lucide-siren class="h-4 w-4 text-slate-400" />{{ $t('emergency') }}: {{ $location['emergency_phone'] }}</a></dd></div>@endif
                            @if ($location['hours'])<div class="flex items-center gap-2 text-slate-700"><x-lucide-clock class="h-4 w-4 text-slate-400" /><dt class="sr-only">{{ $t('hours') }}</dt><dd>{{ $location['hours'] }}</dd></div>@endif
                        </dl>
                        <a href="{{ $map }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-2 font-medium text-brand-700 hover:underline"><x-lucide-map-pin class="h-4 w-4" />{{ $t('open_map') }}</a>
                    </div>
                @endforeach
            </div>
        </section>
    @elseif ($section === 'gallery' && $page['gallery'])
        <section id="gallery" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('gallery') }}</h2>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($page['gallery'] as $photo)
                    <a href="{{ $photo }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg bg-slate-100"><img src="{{ $photo }}" alt="{{ $org['name'] }}" loading="lazy" decoding="async" class="aspect-[4/3] h-full w-full object-cover transition-transform hover:scale-105"></a>
                @endforeach
            </div>
        </section>
    @elseif ($section === 'faqs' && $page['faqs'])
        <section id="faqs" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('faqs') }}</h2>
            <div class="mt-6 max-w-3xl divide-y divide-slate-200 border-y border-slate-200">
                @foreach ($page['faqs'] as $faq)
                    <details class="group py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-slate-900">{{ $faq['question'] }}<x-lucide-chevron-down class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-open:rotate-180" /></summary>
                        <p class="mt-3 text-base leading-7 text-slate-600">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @elseif ($section === 'contact' && ($org['phone'] || $org['email'] || $page['social']))
        <section id="contact" class="py-10">
            <h2 class="{{ $heading }}">{{ $t('contact') }}</h2>
            <ul class="mt-5 flex flex-wrap gap-x-8 gap-y-3 text-sm">
                @if ($org['phone'])<li><a href="tel:{{ preg_replace('/\s+/', '', $org['phone']) }}" class="{{ $link }}"><x-lucide-phone class="h-4 w-4 text-slate-400" />{{ $org['phone'] }}</a></li>@endif
                @if ($org['email'])<li><a href="mailto:{{ $org['email'] }}" class="{{ $link }}"><x-lucide-mail class="h-4 w-4 text-slate-400" />{{ $org['email'] }}</a></li>@endif
                @foreach ($page['social'] as $network => $url)
                    <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer nofollow" class="{{ $link }}"><x-lucide-external-link class="h-4 w-4 text-slate-400" />{{ $network === 'website' ? $t('website') : ucfirst($network) }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif
@endforeach
