@php
    $copy = ui('doctorSite');
    $name = $doctor->name;
    $chambers = collect($doctor->chambers);
    $accepting = $doctor->accepts_appointments;
    $unclaimed = ! $doctor->is_claimed;
    $book = fn (?int $chamber = null) => locale_route('doctors.book', ['doctor' => $doctor->slug]).($chamber ? "?chamber={$chamber}" : '');
    $areas = $chambers->map(fn ($chamber) => $chamber->area?->name)->filter()->unique()->values();
    $textLink = 'inline-flex items-center gap-2 text-sm font-semibold max-lg:min-h-11 text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700';
    $duration = fn (int $years) => $years < 1 ? $copy['background']['underYear'] : ($years === 1 ? $copy['background']['oneYear'] : ui('doctorSite.background.manyYears', ['count' => ui_number($years)]));
    $stats = $unclaimed ? array_values(array_filter([
        $doctor->years_of_experience > 0 ? ['award', 'bg-brand-50 text-brand-700', ui_number($doctor->years_of_experience).'+', $copy['stats']['years'], null] : null,
        $doctor->min_fee !== null ? ['wallet', 'bg-violet-50 text-violet-700', ui_currency($doctor->min_fee, $doctor->currency), $copy['stats']['feeFrom'], null] : null,
    ])) : [
        ['award', 'bg-brand-50 text-brand-700', ui_number($doctor->years_of_experience).'+', $copy['stats']['years'], null],
        ['star', 'bg-accent-100 text-accent-500', ui_number($doctor->rating, 1), ui('doctorSite.stats.rating', ['count' => ui_number($doctor->reviews_count)]), '#reviews'],
        ['wallet', 'bg-violet-50 text-violet-700', $doctor->min_fee !== null ? ui_currency($doctor->min_fee, $doctor->currency) : '—', $copy['stats']['feeFrom'], null],
    ];
    $details = [
        [$copy['details']['specialty'], $doctor->specialtyNames()],
        [$copy['details']['qualifications'], $doctor->degrees],
        [$copy['details']['languages'], collect($doctor->languages)->map(fn ($language) => ui_label('languages', $language))->implode(', ')],
        [$copy['bmdc'], $doctor->registration_number],
    ];
    $details = $unclaimed ? array_filter($details, fn (array $detail): bool => filled($detail[1])) : $details;
    $weekOrder = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
    $shortTime = fn (string $time): string => preg_replace('/[:：][0০]{2}/u', '', $time);
    $weekly = function ($chamber) use ($weekOrder, $shortTime): array {
        $schedule = collect($chamber->schedule)->keyBy('day');

        return array_map(function (string $day) use ($schedule, $shortTime): array {
            $entry = $schedule->get($day);
            $on = $entry !== null && ($entry['is_open'] ?? false);
            $from = $on ? ui_time($entry['opens_at']) : '';
            $to = $on ? ui_time($entry['closes_at']) : '';

            return [
                'day' => $day,
                'label' => ui('weekdays.'.$day),
                'long' => ui('weekdaysLong.'.$day),
                'on' => $on,
                'from' => $from,
                'to' => $to,
                'fromShort' => $shortTime($from),
                'toShort' => $shortTime($to),
            ];
        }, $weekOrder);
    };
    $groupHours = function (array $week): array {
        $by = [];
        foreach ($week as $position => $day) {
            if ($day['on']) {
                $by[$day['from'].' – '.$day['to']][] = $position;
            }
        }

        return array_values(array_map(function (array $positions, string $hours) use ($week): array {
            $parts = [];
            for ($i = 0; $i < count($positions); $i = $j + 1) {
                $j = $i;
                while (isset($positions[$j + 1]) && $positions[$j + 1] === $positions[$j] + 1) {
                    $j++;
                }
                if ($j - $i >= 2) {
                    $parts[] = $week[$positions[$i]]['label'].' – '.$week[$positions[$j]]['label'];
                } else {
                    for ($m = $i; $m <= $j; $m++) {
                        $parts[] = $week[$positions[$m]]['label'];
                    }
                }
            }

            return ['label' => implode(', ', $parts), 'hours' => $hours, 'days' => array_map(fn (int $p): string => $week[$p]['day'], $positions)];
        }, $by, array_keys($by)));
    };
    $chamberData = $chambers->map(function ($chamber) use ($doctor, $book, $weekly, $groupHours, $accepting, $unclaimed, $copy) {
        $groups = $groupHours($weekly($chamber));
        $query = rawurlencode("{$chamber->name}, {$chamber->area?->name}, {$chamber->area?->city}, Bangladesh");

        return [
            'id' => $chamber->id,
            'name' => $chamber->name,
            'hospital' => $chamber->hospital_slug,
            'hospitalUrl' => $chamber->hospital_slug ? locale_route('hospitals.show', ['hospital' => $chamber->hospital_slug]) : null,
            'place' => "{$chamber->address}, {$chamber->area?->name}, {$chamber->area?->city}",
            'short' => "{$chamber->area?->name}, {$chamber->area?->city}",
            'fee' => $chamber->fee === null ? null : ui_currency($chamber->fee, $doctor->currency),
            'phone' => $chamber->phone,
            'tel' => preg_replace('/\s+/', '', (string) $chamber->phone),
            'book' => $accepting && $chamber->fee !== null ? $book($chamber->id) : null,
            'callFirst' => $unclaimed,
            'hoursNote' => $groups === [] ? ($chamber->hours_note ?? ($unclaimed ? $copy['chambers']['askHours'] : null)) : null,
            'directions' => "https://www.google.com/maps/search/?api=1&query={$query}",
            'map' => "https://maps.google.com/maps?q={$query}&z=15&output=embed",
            'weekly' => $weekly($chamber),
            'groups' => $groups,
        ];
    })->all();
    $servicePadSm = (2 - (count($doctor->services) % 2)) % 2;
    $servicePadLg = (3 - (count($doctor->services) % 3)) % 3;
    $callPhone = $chambers->pluck('phone')->filter()->first();
    $callTel = $callPhone ? preg_replace('/\s+/', '', (string) $callPhone) : null;
@endphp

<x-layouts.doctor :doctor="$doctor">
    <div class="max-lg:flex max-lg:flex-col">
    <section class="bg-white max-lg:order-1">
        <div class="mx-auto grid max-w-site gap-6 px-4 pb-10 pt-4 sm:gap-8 sm:px-6 sm:pb-12 sm:pt-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:gap-16 lg:px-8 lg:py-20">
            <div data-reveal data-immediate data-y="20" class="min-w-0 max-lg:flex max-lg:flex-col max-lg:gap-4">
                <p class="inline-flex items-center gap-2 rounded bg-brand-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-brand-700 max-lg:order-3 max-lg:self-start">
                    <x-dynamic-component :component="$unclaimed ? 'lucide-stethoscope' : 'lucide-badge-check'" class="h-4 w-4 shrink-0" />
                    {{ ui('doctorSite.specialist', ['specialty' => $doctor->specialtyNames()]) }}
                </p>
                <h1 class="mt-6 break-words font-display text-[2rem] font-bold leading-[1.12] tracking-[-0.03em] text-slate-900 sm:text-6xl xl:text-7xl max-lg:order-1 max-lg:mt-0">{{ $name }}</h1>
                <p class="mt-4 text-lg font-medium text-slate-500 max-lg:order-2 max-lg:-mt-2 max-lg:text-base">{{ $doctor->degrees }}</p>
                <p class="mt-6 max-w-xl text-base leading-7 text-slate-700 sm:text-xl sm:leading-8 max-lg:order-4 max-lg:mt-0">{{ $doctor->headline }}</p>

                <p class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600 max-lg:order-5 max-lg:mt-0 {{ $areas->isEmpty() ? 'max-lg:hidden' : '' }}">
                    @if (! $unclaimed)
                        <span class="inline-flex items-center gap-1.5 max-lg:hidden">
                            <x-lucide-star class="h-4 w-4 fill-accent-500 text-accent-500" />
                            <span class="font-semibold text-slate-900">{{ ui_number($doctor->rating, 1) }}</span>
                            {{ ui('doctorSite.reviews', ['count' => ui_number($doctor->reviews_count)]) }}
                        </span>
                    @endif
                    @if ($areas->isNotEmpty())
                        <span>{{ ui('doctorSite.sitsAt', ['areas' => $areas->implode($copy['and'])]) }}</span>
                    @endif
                </p>

                @if (! empty($organizations))
                    <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-600 max-lg:order-6 max-lg:mt-0">
                        <span class="inline-flex items-center gap-1.5"><x-lucide-building-2 class="h-4 w-4 text-brand-600" />{{ __('organizations::messages.public.works_with') }}:</span>
                        @foreach ($organizations as $organization)
                            <a href="{{ $organization['url'] }}" class="font-semibold text-brand-700 hover:underline">{{ $organization['name'] }}</a>@if (! $loop->last)<span aria-hidden="true">·</span>@endif
                        @endforeach
                    </p>
                @endif

                @if ($unclaimed)
                    <div class="mt-6 flex max-w-xl items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 max-lg:order-6 max-lg:mt-0">
                        <x-lucide-info class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
                        <div class="min-w-0 text-sm leading-6 text-amber-900">
                            <p class="font-semibold">{{ $copy['unclaimed']['title'] }}</p>
                            <p>{{ $copy['unclaimed']['text'] }}</p>
                            <p class="mt-1 text-xs text-amber-800">{{ ui('doctorSite.unclaimed.collectedOn', ['date' => ui_date($doctor->collected_on)]) }}</p>
                            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 font-medium">
                                @if ($canClaim)
                                    <a href="{{ locale_route('doctors.claim', ['doctor' => $doctor->slug]) }}" rel="nofollow" class="underline underline-offset-2 hover:text-amber-950">{{ __('claims::messages.profile.claim') }}</a>
                                @endif
                                <a href="{{ locale_route('doctors.report', ['doctor' => $doctor->slug]) }}" rel="nofollow" class="underline underline-offset-2 hover:text-amber-950">{{ __('claims::messages.profile.report') }}</a>
                            </p>
                        </div>
                    </div>
                @endif

                <div class="mt-9 flex flex-wrap gap-3 max-lg:order-8 max-lg:mt-0 max-sm:flex-col">
                    @if ($unclaimed && $callTel)
                        <x-ui.button href="tel:{{ $callTel }}" class="h-12 px-7 text-base max-sm:w-full">
                            <x-lucide-phone class="h-5 w-5" />
                            {{ $copy['chambers']['call'] }}
                        </x-ui.button>
                    @endif
                    @if ($accepting)
                        <x-ui.button :href="$book()" data-hero-book class="h-12 px-7 text-base max-sm:w-full">
                            <x-lucide-calendar-days class="h-5 w-5" />
                            {{ ui('common.makeAppointment') }}
                        </x-ui.button>
                    @endif
                    <x-ui.button variant="secondary" href="#chambers" class="h-12 px-7 text-base max-sm:w-full {{ $accepting ? 'max-lg:hidden' : '' }}">{{ $copy['chambersHours'] }}</x-ui.button>
                </div>

                @php
                    $links = collect($doctor->social)->filter(fn ($url) => is_string($url) && preg_match('#^https?://#i', $url));
                    $website = $links->get('website');
                    $profiles = [['facebook', 'Facebook', 'facebook', 'hover:text-[#1877F2]'], ['youtube', 'YouTube', 'youtube', 'hover:text-[#FF0000]'], ['linkedin', 'LinkedIn', 'linkedin', 'hover:text-[#0A66C2]']];
                @endphp
                @if ($links->isNotEmpty() || ($callTel && ! $unclaimed))
                    <div class="mt-5 flex flex-wrap items-center gap-3 max-lg:order-9 max-lg:mt-0 max-lg:gap-2 {{ $links->isEmpty() ? 'lg:hidden' : '' }}">
                        @if ($callTel && ! $unclaimed)
                            <a href="tel:{{ $callTel }}" title="{{ $copy['chambers']['call'] }}" aria-label="{{ $copy['chambers']['call'] }}" class="flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-brand-700 transition-colors hover:border-brand-600 lg:hidden">
                                <x-lucide-phone class="h-[18px] w-[18px]" />
                            </a>
                        @endif
                        @if ($website)
                            <a href="{{ $website }}" target="_blank" rel="nofollow noopener noreferrer" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700 max-lg:h-11 max-lg:w-11 max-lg:justify-center max-lg:px-0">
                                <x-lucide-globe class="h-4 w-4 shrink-0 text-brand-600 max-lg:h-[18px] max-lg:w-[18px]" />
                                <span class="max-lg:sr-only">{{ ui('doctorSite.visitWebsite') }}</span>
                                <x-lucide-arrow-up-right class="h-4 w-4 text-slate-400 max-lg:hidden" />
                            </a>
                        @endif
                        @foreach ($profiles as [$key, $label, $icon, $hover])
                            @if ($links->has($key))
                                <a href="{{ $links[$key] }}" target="_blank" rel="nofollow noopener noreferrer" title="{{ $label }}" aria-label="{{ $label }} - {{ $name }}" class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:border-slate-300 max-lg:h-11 max-lg:w-11 {{ $hover }}">
                                    <x-doctor.social-icon :name="$icon" class="h-[18px] w-[18px]" />
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if ($stats)
                <ul class="mt-10 grid grid-cols-3 gap-3 max-lg:order-7 max-lg:mt-0 max-sm:grid-cols-2 max-sm:gap-2.5">
                    @foreach ($stats as [$icon, $tone, $value, $caption, $href])
                        @php
                            $wide = $loop->last ? 'max-sm:flex max-sm:items-center max-sm:gap-3.5' : '';
                        @endphp
                        <li class="min-w-0 {{ $loop->last ? 'max-sm:col-span-2' : '' }}">
                            @if ($href)
                                <a href="{{ $href }}" class="block h-full rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-brand-600 max-sm:p-3.5 {{ $wide }}">
                            @else
                                <div class="block h-full rounded-xl border border-slate-200 bg-white p-4 max-sm:p-3.5 {{ $wide }}">
                            @endif
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $tone }}">
                                    <x-dynamic-component :component="'lucide-'.$icon" class="h-[18px] w-[18px]" />
                                </span>
                                <span class="mt-3 block min-w-0 {{ $loop->last ? 'max-sm:mt-0' : 'max-sm:mt-2.5' }}">
                                    <span class="block font-display text-2xl font-bold leading-tight text-slate-900">{{ $value }}</span>
                                    <span class="mt-0.5 block text-xs leading-snug text-slate-500">{{ $caption }}</span>
                                </span>
                            @if ($href)
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @endif
            </div>

            <div data-reveal data-immediate data-delay="0.2" data-y="36" class="relative w-full max-lg:order-first sm:max-lg:mx-auto sm:max-lg:max-w-md lg:mx-auto">
                <div data-parallax="24" class="relative aspect-[4/5] overflow-hidden rounded-xl bg-brand-50 max-lg:max-h-[70svh] max-lg:rounded-2xl max-lg:bg-gradient-to-br max-lg:from-brand-50 max-lg:to-brand-100 max-lg:*:transform-none!">
                    <div class="h-full w-full">
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="{{ $name }}" fetchpriority="high" decoding="async" class="absolute inset-0 h-full w-full object-cover max-lg:object-top" referrerpolicy="no-referrer">
                        @else
                            <span class="absolute inset-0 flex items-center justify-center font-display text-8xl font-bold text-brand-300">{{ $doctor->initials }}</span>
                        @endif
                    </div>
                    @if ($doctor->photo_url)
                        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-slate-900/40 to-transparent lg:hidden"></div>
                    @endif
                </div>
                @if ($doctor->registration_number || ! $unclaimed)
                <div class="absolute -bottom-5 left-6 rounded-lg border border-slate-200 bg-white px-5 py-4 max-lg:relative max-lg:bottom-auto max-lg:left-auto max-lg:z-10 max-lg:-mt-7 max-lg:mx-4 max-lg:flex max-lg:items-center max-lg:gap-3 max-lg:rounded-xl max-lg:px-4 max-lg:py-3 max-lg:shadow-lg max-lg:shadow-slate-900/10">
                    <span aria-hidden="true" class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700 max-lg:flex"><x-dynamic-component :component="$unclaimed ? 'lucide-id-card' : 'lucide-badge-check'" class="h-5 w-5" /></span>
                    <div class="min-w-0">
                        <p class="text-xs uppercase tracking-[0.14em] text-slate-500">{{ $copy['bmdc'] }}</p>
                        <p class="mt-0.5 break-words text-base font-semibold text-slate-900">{{ $doctor->registration_number }}</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </section>

    <x-doctor.site-section id="about" :eyebrow="$copy['about']['eyebrow']" :title="ui('doctorSite.about.title', ['name' => $name])" class="border-t border-slate-200 bg-white max-lg:order-3">
        <div class="grid gap-8 sm:gap-10 {{ $unclaimed && ! $doctor->bio_html ? 'max-w-3xl' : 'lg:grid-cols-[1.5fr_1fr] lg:gap-16' }}">
            @if ($doctor->bio_html || ! $unclaimed)
                <div class="article-body article-body-compact article-body-fluid min-w-0 break-words">{!! $doctor->bio_html !!}</div>
            @endif
            <dl class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                @foreach ($details as [$label, $value])
                    <div class="px-4 py-3.5 sm:px-6 sm:py-4">
                        <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 break-words text-base font-medium text-slate-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </x-doctor.site-section>

    @if ($doctor->services)
        <x-doctor.site-section id="services" :eyebrow="$copy['services']['eyebrow']" :title="$copy['services']['title']" class="max-lg:order-4">
            <ol class="grid gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($doctor->services as $index => $service)
                    <li class="bg-white">
                        <{{ $accepting ? 'a' : 'div' }} @if ($accepting) href="{{ $book() }}" @endif class="group flex h-full min-h-14 items-center gap-3 px-4 py-4 transition-colors sm:gap-4 sm:px-5 sm:py-5 {{ $accepting ? 'hover:bg-brand-50' : '' }}">
                            <span class="font-display text-xl font-bold tabular-nums text-brand-200 transition-colors group-hover:text-brand-600 sm:text-2xl">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                            <span class="min-w-0 flex-1 break-words text-base font-semibold leading-snug text-slate-900 sm:text-lg">{{ $service }}</span>
                            @if ($accepting)<x-lucide-arrow-right class="h-4 w-4 shrink-0 -translate-x-1 text-brand-600 opacity-0 transition-all group-hover:translate-x-0 group-hover:opacity-100" />@endif
                        </{{ $accepting ? 'a' : 'div' }}>
                    </li>
                @endforeach
                @for ($i = 0; $i < $servicePadSm; $i++)
                    <li aria-hidden="true" class="hidden bg-white sm:block lg:hidden"></li>
                @endfor
                @for ($i = 0; $i < $servicePadLg; $i++)
                    <li aria-hidden="true" class="hidden bg-white lg:block"></li>
                @endfor
            </ol>
        </x-doctor.site-section>
    @endif

    @if ($doctor->experience || $doctor->education)
        <x-doctor.site-section id="experience" :eyebrow="$copy['background']['eyebrow']" :title="$copy['background']['title']" class="border-b border-slate-200 bg-white max-lg:order-5">
            <div class="grid gap-10 sm:gap-12 lg:grid-cols-2 lg:gap-16">
                @foreach ([['experience', $doctor->experience], ['education', $doctor->education]] as [$kind, $items])
                    <div>
                        <h3 class="font-display text-xl font-bold text-slate-900">{{ $copy['background'][$kind] }}</h3>
                        <div class="mt-6">
                            <ol class="space-y-5 border-l border-slate-200 pl-6">
                                @foreach ($items as $item)
                                    @php
                                        $period = $kind === 'experience'
                                            ? $item['startYear'].' – '.($item['endYear'] ?? $copy['background']['present']).' · '.$duration((int) (($item['endYear'] ?? (int) date('Y')) - $item['startYear']))
                                            : (string) $item['year'];
                                    @endphp
                                    <li class="relative min-w-0 break-words">
                                        <span class="absolute -left-[1.8rem] top-1.5 h-2.5 w-2.5 rounded-full bg-brand-600 ring-4 ring-white"></span>
                                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $period }}</p>
                                        <p class="mt-1 font-medium text-slate-900">{{ $kind === 'experience' ? $item['role'] : $item['degree'] }}</p>
                                        <p class="text-sm text-slate-600">{{ $kind === 'experience' ? $item['organization'] : collect([$item['institution'], $item['country']])->filter()->implode(', ') }}</p>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-doctor.site-section>
    @endif

    @if ($chamberData)
        <x-doctor.site-section id="chambers" :eyebrow="$copy['chambers']['eyebrow']" :title="$copy['chambers']['title']" class="max-lg:order-2">
            <x-doctor.chambers :chambers="$chamberData" />
        </x-doctor.site-section>
    @endif

    @if (! empty($doctor->faqs))
        <x-doctor.site-section id="faq" :eyebrow="ui('doctorSite.faq.eyebrow')" :title="ui('doctorSite.faq.title', ['name' => $name])" class="border-t border-slate-200 bg-white max-lg:order-6">
            <div class="max-w-4xl border-t border-slate-300">
                @foreach ($doctor->faqs as $faq)
                    <details class="group border-b border-slate-200">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-4 font-display text-lg font-bold text-slate-900 sm:gap-6 sm:py-5 sm:text-xl [&::-webkit-details-marker]:hidden">
                            <span class="min-w-0 break-words">{{ $faq['question'] }}</span>
                            <x-lucide-plus class="h-5 w-5 shrink-0 text-slate-400 transition-transform group-open:rotate-45" />
                        </summary>
                        <p class="max-w-3xl whitespace-pre-line break-words pb-5 text-base leading-7 text-slate-600 sm:pb-6">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </x-doctor.site-section>
    @endif

    @if (! $unclaimed)
    @php($review = ui('doctorSite.reviewSection'))
    <x-doctor.site-section id="reviews" :eyebrow="$review['eyebrow']" :title="ui('doctorSite.reviewSection.title', ['name' => $name])" class="border-t border-slate-200 max-lg:order-7">
        <div class="space-y-5" x-data="{ visible: 4, writing: {{ $errors->any() ? 'true' : 'false' }}, rating: {{ (int) old('rating', 0) }}, hover: 0, labels: @js($review['ratingLabels']) }">
            <div class="grid overflow-hidden rounded-xl border border-slate-200 bg-white lg:grid-cols-2">
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:gap-6 sm:p-8">
                    <div class="flex shrink-0 flex-col items-center gap-2 text-center sm:w-36">
                        <span class="font-display text-5xl sm:text-6xl font-bold leading-none text-slate-900">{{ $reviewSummary['count'] > 0 ? ui_number($reviewSummary['average'], 1) : '—' }}</span>
                        <x-stars :value="$reviewSummary['average']" size="h-5 w-5" />
                        <p class="text-sm text-slate-500">{{ ui('doctorSite.reviewSection.basedOn', ['count' => ui_number($reviewSummary['count'])]) }}</p>
                    </div>
                    <ul class="flex w-full flex-1 flex-col justify-center gap-2.5 sm:w-auto sm:gap-2" aria-label="{{ $review['eyebrow'] }}">
                        @foreach ([5, 4, 3, 2, 1] as $stars)
                            @php($share = $reviewSummary['count'] > 0 ? ($reviewSummary['distribution'][$stars] / $reviewSummary['count']) * 100 : 0)
                            <li class="flex items-center gap-3 text-sm text-slate-600">
                                <span class="flex w-9 shrink-0 items-center gap-1 tabular-nums" aria-label="{{ ui('doctorSite.reviewSection.starsLabel', ['count' => ui_number($stars)]) }}">
                                    {{ ui_number($stars) }}
                                    <x-lucide-star class="h-3.5 w-3.5 fill-accent-500 text-accent-500" />
                                </span>
                                <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full rounded-full bg-accent-500" style="width: {{ $share }}%"></span></span>
                                <span class="w-7 shrink-0 text-right tabular-nums text-slate-400">{{ ui_number($reviewSummary['distribution'][$stars]) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex flex-col items-center justify-center gap-4 border-t border-slate-100 bg-slate-50/70 p-5 text-center sm:p-8 lg:items-end lg:border-l lg:border-t-0 lg:text-right">
                    <div class="max-w-sm">
                        <p class="font-display text-xl font-bold text-slate-900 sm:text-2xl">{{ $review['visited'] }}</p>
                        <p class="mt-1.5 text-sm leading-6 text-slate-500">{{ $review['writeText'] }}</p>
                    </div>
                    <button type="button" @click="writing = true" aria-haspopup="dialog" class="inline-flex h-12 items-center justify-center gap-2 rounded-md bg-brand-600 px-8 text-base font-semibold text-white transition-colors hover:bg-brand-700 max-sm:w-full">
                        <x-lucide-pen-line class="h-4 w-4" />
                        {{ $review['write'] }}
                    </button>
                </div>
            </div>

            <div x-show="writing" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-900/50 p-4" @keydown.escape.window="writing = false" role="dialog" aria-modal="true">
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl sm:p-8" @click.outside="writing = false">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="font-display text-2xl font-bold text-slate-900">{{ $review['write'] }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $review['writeText'] }}</p>
                        </div>
                        <button type="button" @click="writing = false" aria-label="Close" class="-mr-2 -mt-2 flex h-11 w-11 shrink-0 items-center justify-center rounded text-slate-400 hover:bg-slate-100 sm:m-0 sm:h-auto sm:w-auto sm:p-1"><x-lucide-x class="h-5 w-5" /></button>
                    </div>

                    <form method="POST" action="{{ locale_route('doctors.reviews.store', ['doctor' => $doctor->slug]) }}" class="mt-6 space-y-5">
                        @csrf
                        <fieldset>
                            <legend class="text-sm font-semibold text-slate-800">{{ $review['rating'] }}</legend>
                            <div class="mt-3 flex flex-wrap items-center gap-1.5" @mouseleave="hover = 0">
                                @foreach (range(1, 5) as $value)
                                    <label class="cursor-pointer rounded p-0.5 transition-transform hover:scale-110" @mouseenter="hover = {{ $value }}">
                                        <input type="radio" name="rating" value="{{ $value }}" x-model.number="rating" class="sr-only" required>
                                        <x-lucide-star class="h-9 w-9 transition-colors sm:h-10 sm:w-10" ::class="(hover || rating) >= {{ $value }} ? 'fill-accent-500 text-accent-500' : 'text-slate-300'" />
                                    </label>
                                @endforeach
                                <span class="text-base font-medium text-slate-700 sm:ml-3" x-text="(hover || rating) > 0 ? labels[(hover || rating) - 1] : ''"></span>
                            </div>
                            @error('rating')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                        </fieldset>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-form.input name="patient_name" :label="$review['name']" required />
                            <div>
                                <x-form.input name="phone" type="tel" :label="$review['mobile']" required />
                                <p class="mt-1 text-xs text-slate-500">{{ $review['mobileHint'] }}</p>
                            </div>
                        </div>
                        <div x-data="reviewForm(@js([
                            'codeUrl' => url('/api/v1/doctors/'.$doctor->slug.'/reviews/code'),
                            'sendLabel' => __('reviews::messages.send_code'),
                            'resendLabel' => __('reviews::messages.resend_in'),
                            'sentNote' => __('reviews::messages.code_sent'),
                            'networkNote' => __('reviews::messages.network'),
                        ]))">
                            <div class="grid items-start gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                                <x-form.input name="code" :label="__('reviews::messages.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="4" required />
                                <button type="button" @click="sendCode($el.closest('form'))" :disabled="wait > 0 || sending" class="inline-flex h-10 items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:border-brand-600 hover:text-brand-700 disabled:pointer-events-none disabled:opacity-60 sm:mt-[1.625rem]">
                                    <span x-text="buttonLabel">{{ __('reviews::messages.send_code') }}</span>
                                </button>
                            </div>
                            <p x-show="note" x-cloak role="status" class="mt-1.5 text-xs text-slate-600" x-text="note"></p>
                        </div>

                        <x-form.textarea name="comment" :label="$review['comment']" rows="4" placeholder="{{ $review['commentPlaceholder'] }}" />

                        <x-ui.button type="submit" class="h-12 px-8 text-base">{{ $review['submit'] }}</x-ui.button>
                    </form>
                </div>
            </div>

            @if (session('status'))
                <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">{{ session('status') }}</p>
            @endif

            @if ($reviews->isEmpty())
                <p class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">{{ $review['noReviews'] }}</p>
            @else
                <ul class="grid gap-4 md:grid-cols-2">
                    @foreach ($reviews as $index => $item)
                        @php($parts = explode(' ', $item->patient_name, 2))
                        <li x-show="{{ $index }} < visible" @if ($index >= 4) x-cloak @endif class="flex flex-col rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-start gap-3">
                                <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700">{{ strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1] ?? '', 0, 1)) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $item->patient_name }}</p>
                                    <p class="text-xs text-slate-500">{{ ui_date($item->created_at) }}</p>
                                </div>
                                <x-stars :value="$item->rating" />
                            </div>
                            @if ($item->comment)
                                <p class="mt-2 line-clamp-3 flex-1 break-words text-[0.9375rem] leading-6 text-slate-700 sm:text-sm">{{ $item->comment }}</p>
                            @endif
                            @if ($item->verified)
                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700"><x-lucide-badge-check class="h-3.5 w-3.5" />{{ $review['verified'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($reviews->count() > 4)
                    <div x-show="visible < {{ $reviews->count() }}" class="mt-6 flex justify-center">
                        <button type="button" @click="visible += 8" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700">
                            <x-lucide-chevron-down class="h-4 w-4" />
                            {{ ui('common.viewMore') }}
                            <span class="text-slate-400">(<span x-text="Math.max(0, {{ $reviews->count() }} - visible)"></span>)</span>
                        </button>
                    </div>
                @endif
            @endif
        </div>
    </x-doctor.site-section>
    @endif

    @if ($articles)
        <x-doctor.site-section id="articles" :eyebrow="ui('doctorSite.articles.eyebrow')" :title="ui('doctorSite.articles.title', ['name' => $name])" class="border-t border-slate-200 bg-white max-lg:order-8">
            <x-slot:action>
                <a href="{{ locale_route('doctors.blogs.index', ['doctor' => $doctor->slug]) }}" class="{{ $textLink }}">{{ ui('doctorSite.articles.viewAll') }}<x-lucide-arrow-right class="h-4 w-4" /></a>
            </x-slot:action>
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $post)
                    <x-blog.card :post="$post" />
                @endforeach
            </div>
        </x-doctor.site-section>
    @endif

    @if ($accepting)
    <section data-book-end class="bg-brand-600 max-lg:order-9">
        <div class="mx-auto flex max-w-site flex-col gap-5 px-4 py-10 sm:gap-6 sm:px-6 sm:py-14 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div class="min-w-0">
                <h2 class="break-words font-display text-2xl font-bold tracking-tight text-white sm:text-4xl">{{ ui('doctorSite.cta.title', ['name' => $name]) }}</h2>
                <p class="mt-2 text-base text-brand-50">{{ $copy['cta']['text'] }}</p>
            </div>
            <a href="{{ $book() }}" class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-md bg-white px-7 text-base font-semibold text-brand-700 hover:bg-brand-50 max-sm:w-full">
                <x-lucide-calendar-days class="h-5 w-5" />
                {{ ui('common.makeAppointment') }}
            </a>
        </div>
    </section>
    @endif
    </div>

    @if ($accepting)
        <div x-data="{ show: false, check() { const hero = document.querySelector('[data-hero-book]'); const end = document.querySelector('[data-book-end]'); if (! hero) { return; } this.show = hero.getBoundingClientRect().bottom < 0 && (! end || end.getBoundingClientRect().top > window.innerHeight); } }" x-init="check()" @scroll.window.passive="check()" @resize.window.passive="check()" x-show="show" x-cloak x-transition:enter="transition duration-200 ease-out motion-reduce:transition-none" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0" x-transition:leave="transition duration-150 ease-in motion-reduce:transition-none" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full" class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 backdrop-blur lg:hidden print:hidden">
            <div class="mx-auto flex max-w-site items-center gap-4 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 sm:px-6">
                @if ($doctor->min_fee !== null)
                    <p class="min-w-0 leading-tight">
                        <span class="block truncate text-xs text-slate-500">{{ $copy['stats']['feeFrom'] }}</span>
                        <span class="block truncate font-display text-lg font-bold text-slate-900">{{ ui_currency($doctor->min_fee, $doctor->currency) }}</span>
                    </p>
                @endif
                <x-ui.button :href="$book()" class="h-11 min-w-0 flex-1 px-5 text-base">
                    <x-lucide-calendar-days class="h-5 w-5 shrink-0" />
                    <span class="truncate">{{ ui('common.makeAppointment') }}</span>
                </x-ui.button>
            </div>
        </div>
    @endif
</x-layouts.doctor>
