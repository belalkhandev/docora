@php
    $copy = ui('doctorSite');
    $name = $doctor->name;
    $chambers = collect($doctor->chambers);
    $book = fn (?int $chamber = null) => locale_route('doctors.book', ['doctor' => $doctor->slug]).($chamber ? "?chamber={$chamber}" : '');
    $areas = $chambers->map(fn ($chamber) => $chamber->area?->name)->filter()->unique()->values();
    $textLink = 'inline-flex items-center gap-2 text-sm font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700';
    $duration = fn (int $years) => $years < 1 ? $copy['background']['underYear'] : ($years === 1 ? $copy['background']['oneYear'] : ui('doctorSite.background.manyYears', ['count' => ui_number($years)]));
    $stats = [
        ['award', 'bg-brand-50 text-brand-700', ui_number($doctor->years_of_experience).'+', $copy['stats']['years'], null],
        ['star', 'bg-accent-100 text-accent-500', ui_number($doctor->rating, 1), ui('doctorSite.stats.rating', ['count' => ui_number($doctor->reviews_count)]), '#reviews'],
        ['wallet', 'bg-violet-50 text-violet-700', $doctor->min_fee !== null ? ui_currency($doctor->min_fee, $doctor->currency) : '—', $copy['stats']['feeFrom'], null],
    ];
    $details = [
        [$copy['details']['specialty'], $doctor->specialty->name],
        [$copy['details']['qualifications'], $doctor->degrees],
        [$copy['details']['languages'], collect($doctor->languages)->map(fn ($language) => ui_label('languages', $language))->implode(', ')],
        [$copy['bmdc'], $doctor->registration_number],
    ];
    $chamberData = $chambers->map(function ($chamber) use ($doctor, $book) {
        $query = rawurlencode("{$chamber->name}, {$chamber->area?->name}, {$chamber->area?->city}, Bangladesh");

        return [
            'id' => $chamber->id,
            'name' => $chamber->name,
            'hospital' => $chamber->hospital_slug,
            'hospitalUrl' => $chamber->hospital_slug ? locale_route('hospitals.show', ['hospital' => $chamber->hospital_slug]) : null,
            'place' => "{$chamber->address}, {$chamber->area?->name}, {$chamber->area?->city}",
            'short' => "{$chamber->area?->name}, {$chamber->area?->city}",
            'fee' => ui_currency($chamber->fee, $doctor->currency),
            'phone' => $chamber->phone,
            'tel' => preg_replace('/\s+/', '', (string) $chamber->phone),
            'book' => $book($chamber->id),
            'directions' => "https://www.google.com/maps/search/?api=1&query={$query}",
            'map' => "https://maps.google.com/maps?q={$query}&z=15&output=embed",
            'days' => collect($chamber->schedule)->where('is_open', true)->map(fn ($day) => [
                'day' => $day['day'],
                'label' => ui('weekdays.'.$day['day']),
                'hours' => ui_time($day['opens_at']).' – '.ui_time($day['closes_at']),
            ])->values()->all(),
        ];
    })->all();
    $servicePadSm = (2 - (count($doctor->services) % 2)) % 2;
    $servicePadLg = (3 - (count($doctor->services) % 3)) % 3;
@endphp

<x-layouts.doctor :doctor="$doctor">
    <section class="bg-white">
        <div class="mx-auto grid max-w-site gap-10 px-4 py-12 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:gap-16 lg:px-8 lg:py-20">
            <div data-reveal data-immediate data-y="20">
                <p class="inline-flex items-center gap-2 rounded bg-brand-50 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-brand-700">
                    <x-lucide-badge-check class="h-4 w-4" />
                    {{ ui('doctorSite.specialist', ['specialty' => $doctor->specialty->name]) }}
                </p>
                <h1 class="mt-6 font-display text-5xl font-bold leading-[1.12] tracking-[-0.03em] text-slate-900 sm:text-6xl xl:text-7xl">{{ $name }}</h1>
                <p class="mt-4 text-lg font-medium text-slate-500">{{ $doctor->degrees }}</p>
                <p class="mt-6 max-w-xl text-xl leading-8 text-slate-700">{{ $doctor->headline }}</p>

                <p class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <x-lucide-star class="h-4 w-4 fill-accent-500 text-accent-500" />
                        <span class="font-semibold text-slate-900">{{ ui_number($doctor->rating, 1) }}</span>
                        {{ ui('doctorSite.reviews', ['count' => ui_number($doctor->reviews_count)]) }}
                    </span>
                    @if ($areas->isNotEmpty())
                        <span>{{ ui('doctorSite.sitsAt', ['areas' => $areas->implode($copy['and'])]) }}</span>
                    @endif
                </p>

                <div class="mt-9 flex flex-wrap gap-3">
                    <x-ui.button :href="$book()" class="h-12 px-7 text-base">
                        <x-lucide-calendar-days class="h-5 w-5" />
                        {{ ui('common.makeAppointment') }}
                    </x-ui.button>
                    <x-ui.button variant="secondary" href="#chambers" class="h-12 px-7 text-base">{{ $copy['chambersHours'] }}</x-ui.button>
                </div>

                @php
                    $links = collect($doctor->social)->filter(fn ($url) => is_string($url) && preg_match('#^https?://#i', $url));
                    $website = $links->get('website');
                    $profiles = [['facebook', 'Facebook', 'facebook', 'hover:text-[#1877F2]'], ['youtube', 'YouTube', 'youtube', 'hover:text-[#FF0000]'], ['linkedin', 'LinkedIn', 'linkedin', 'hover:text-[#0A66C2]']];
                @endphp
                @if ($links->isNotEmpty())
                    <div class="mt-5 flex flex-wrap items-center gap-3">
                        @if ($website)
                            <a href="{{ $website }}" target="_blank" rel="nofollow noopener noreferrer" class="inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700">
                                <x-lucide-globe class="h-4 w-4 text-brand-600" />
                                {{ ui('doctorSite.visitWebsite') }}
                                <span class="font-normal text-slate-400">{{ preg_replace('#^www\.#i', '', parse_url($website, PHP_URL_HOST) ?: $website) }}</span>
                                <x-lucide-arrow-up-right class="h-4 w-4 text-slate-400" />
                            </a>
                        @endif
                        @foreach ($profiles as [$key, $label, $icon, $hover])
                            @if ($links->has($key))
                                <a href="{{ $links[$key] }}" target="_blank" rel="nofollow noopener noreferrer" title="{{ $label }}" aria-label="{{ $label }} - {{ $name }}" class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:border-slate-300 {{ $hover }}">
                                    <x-doctor.social-icon :name="$icon" class="h-[18px] w-[18px]" />
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif

                <ul class="mt-10 grid grid-cols-3 gap-3">
                    @foreach ($stats as [$icon, $tone, $value, $caption, $href])
                        <li>
                            @if ($href)
                                <a href="{{ $href }}" class="block h-full rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-brand-600">
                            @else
                                <div class="block h-full rounded-xl border border-slate-200 bg-white p-4">
                            @endif
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $tone }}">
                                    <x-dynamic-component :component="'lucide-'.$icon" class="h-[18px] w-[18px]" />
                                </span>
                                <span class="mt-3 block font-display text-2xl font-bold leading-tight text-slate-900">{{ $value }}</span>
                                <span class="mt-0.5 block text-xs leading-snug text-slate-500">{{ $caption }}</span>
                            @if ($href)
                                </a>
                            @else
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <div data-reveal data-immediate data-delay="0.2" data-y="36" class="relative mx-auto w-full max-w-md lg:max-w-none">
                <div data-parallax="24" class="relative aspect-[4/5] overflow-hidden rounded-xl bg-brand-50">
                    <div class="h-full w-full">
                        @if ($doctor->photo_url)
                            <img src="{{ $doctor->photo_url }}" alt="{{ $name }}" class="absolute inset-0 h-full w-full object-cover" referrerpolicy="no-referrer">
                        @else
                            <span class="absolute inset-0 flex items-center justify-center font-display text-8xl font-bold text-brand-300">{{ $doctor->initials }}</span>
                        @endif
                    </div>
                </div>
                <div class="absolute -bottom-5 left-4 right-4 rounded-lg border border-slate-200 bg-white px-5 py-4 sm:left-6 sm:right-auto">
                    <p class="text-xs uppercase tracking-[0.14em] text-slate-500">{{ $copy['bmdc'] }}</p>
                    <p class="mt-0.5 text-base font-semibold text-slate-900">{{ $doctor->registration_number }}</p>
                </div>
            </div>
        </div>
    </section>

    @if ($doctor->services)
        <x-doctor.site-section id="services" :eyebrow="$copy['services']['eyebrow']" :title="$copy['services']['title']">
            <ol class="grid gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($doctor->services as $index => $service)
                    <li class="bg-white">
                        <a href="{{ $book() }}" class="group flex h-full items-center gap-4 px-5 py-5 transition-colors hover:bg-brand-50">
                            <span class="font-display text-2xl font-bold tabular-nums text-brand-200 transition-colors group-hover:text-brand-600">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                            <span class="flex-1 text-lg font-semibold leading-snug text-slate-900">{{ $service }}</span>
                            <x-lucide-arrow-right class="h-4 w-4 shrink-0 -translate-x-1 text-brand-600 opacity-0 transition-all group-hover:translate-x-0 group-hover:opacity-100" />
                        </a>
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
        <x-doctor.site-section id="experience" :eyebrow="$copy['background']['eyebrow']" :title="$copy['background']['title']" class="border-b border-slate-200 bg-white">
            <div class="grid gap-12 lg:grid-cols-2 lg:gap-16">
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
                                    <li class="relative">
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
        <x-doctor.site-section id="chambers" :eyebrow="$copy['chambers']['eyebrow']" :title="$copy['chambers']['title']">
            <div x-data="{ chambers: @js($chamberData), selected: 0, today: ['saturday','sunday','monday','tuesday','wednesday','thursday','friday'][(new Date().getDay() + 1) % 7] }" class="grid gap-5 lg:grid-cols-[21rem_1fr]">
                <ul class="flex gap-3 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible lg:pb-0" role="tablist" aria-label="{{ $copy['chambers']['title'] }}">
                    <template x-for="(item, index) in chambers" :key="item.id">
                        <li class="min-w-[17rem] lg:min-w-0">
                            <button type="button" role="tab" :aria-selected="selected === index" @click="selected = index" class="flex w-full items-start gap-3 rounded-xl border p-4 text-left transition-colors" :class="selected === index ? 'border-brand-600 bg-brand-50' : 'border-slate-200 bg-white hover:border-brand-300'">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg" :class="selected === index ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500'">
                                    <x-lucide-map-pin class="h-5 w-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-base font-semibold text-slate-900" x-text="item.name"></span>
                                    <span class="block truncate text-sm text-slate-500" x-text="item.short"></span>
                                    <span class="mt-1 block text-sm font-semibold text-brand-700"><span x-text="item.fee"></span> <span class="text-xs font-normal text-slate-400">/ {{ mb_strtolower(ui('common.visitFee')) }}</span></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>

                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white" role="tabpanel" x-data="{ get c() { return chambers[selected]; } }">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <h3 class="font-display text-2xl font-bold text-slate-900">
                                    <template x-if="c.hospitalUrl"><a :href="c.hospitalUrl" class="hover:text-brand-700" x-text="c.name"></a></template>
                                    <template x-if="!c.hospitalUrl"><span x-text="c.name"></span></template>
                                </h3>
                                <span x-show="c.hospital" class="rounded bg-brand-50 px-2 py-0.5 text-[0.68rem] font-semibold uppercase tracking-wider text-brand-700">{{ $copy['chambers']['hospital'] }}</span>
                            </div>
                            <p class="mt-1.5 text-sm leading-6 text-slate-600" x-text="c.place"></p>
                            <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-sm">
                                <a x-show="c.phone" :href="'tel:' + c.tel" class="inline-flex items-center gap-2 text-slate-700 hover:text-brand-700"><x-lucide-phone class="h-4 w-4 text-slate-400" /><span x-text="c.phone"></span></a>
                                <a :href="c.directions" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 font-medium text-slate-700 hover:text-brand-700"><x-lucide-navigation class="h-4 w-4 text-slate-400" />{{ $copy['chambers']['directions'] }}</a>
                            </div>
                        </div>
                        <a :href="c.book" class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-md bg-brand-600 px-6 text-sm font-medium text-white transition-colors hover:bg-brand-700"><x-lucide-calendar-days class="h-4 w-4" />{{ $copy['chambers']['bookHere'] }}</a>
                    </div>

                    <div class="grid md:grid-cols-[1fr_1.1fr]">
                        <div class="p-5 sm:p-6">
                            <p class="text-[0.68rem] font-semibold uppercase tracking-wider text-slate-500">{{ $copy['chambers']['visiting'] }}</p>
                            <ul class="mt-3 divide-y divide-slate-100">
                                <template x-for="entry in c.days" :key="entry.day">
                                    <li class="flex items-center justify-between gap-3 py-2.5 text-sm" :class="entry.day === today ? 'font-semibold' : ''">
                                        <span class="flex items-center gap-2 text-slate-900"><x-lucide-check class="h-3.5 w-3.5 text-brand-600" stroke-width="3" /><span x-text="entry.label"></span></span>
                                        <span class="text-slate-700" x-text="entry.hours"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <div class="min-h-64 border-t border-slate-100 md:border-l md:border-t-0">
                            <iframe :title="c.name" :src="c.map" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-full min-h-64 w-full border-0"></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </x-doctor.site-section>
    @endif

    <x-doctor.site-section id="about" :eyebrow="$copy['about']['eyebrow']" :title="ui('doctorSite.about.title', ['name' => $name])" class="border-y border-slate-200 bg-white">
        <div class="grid gap-10 lg:grid-cols-[1.5fr_1fr] lg:gap-16">
            <p class="whitespace-pre-line text-lg leading-8 text-slate-700">{{ $doctor->bio }}</p>
            <dl class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                @foreach ($details as [$label, $value])
                    <div class="px-6 py-4">
                        <dt class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 text-base font-medium text-slate-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </x-doctor.site-section>

    @php($review = ui('doctorSite.reviewSection'))
    <x-doctor.site-section id="reviews" :eyebrow="$review['eyebrow']" :title="ui('doctorSite.reviewSection.title', ['name' => $name])">
        <div class="space-y-5" x-data="{ visible: 4, writing: {{ $errors->any() ? 'true' : 'false' }}, rating: {{ (int) old('rating', 0) }}, hover: 0, labels: @js($review['ratingLabels']) }">
            <div class="grid overflow-hidden rounded-xl border border-slate-200 bg-white lg:grid-cols-2">
                <div class="flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
                    <div class="flex shrink-0 flex-col items-center gap-2 text-center sm:w-36">
                        <span class="font-display text-6xl font-bold leading-none text-slate-900">{{ $reviewSummary['count'] > 0 ? ui_number($reviewSummary['average'], 1) : '—' }}</span>
                        <x-stars :value="$reviewSummary['average']" size="h-5 w-5" />
                        <p class="text-sm text-slate-500">{{ ui('doctorSite.reviewSection.basedOn', ['count' => ui_number($reviewSummary['count'])]) }}</p>
                    </div>
                    <ul class="flex flex-1 flex-col justify-center gap-2" aria-label="{{ $review['eyebrow'] }}">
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

                <div class="flex flex-col items-center justify-center gap-4 border-t border-slate-100 bg-slate-50/70 p-6 text-center sm:p-8 lg:items-end lg:border-l lg:border-t-0 lg:text-right">
                    <div class="max-w-sm">
                        <p class="font-display text-2xl font-bold text-slate-900">{{ $review['visited'] }}</p>
                        <p class="mt-1.5 text-sm leading-6 text-slate-500">{{ $review['writeText'] }}</p>
                    </div>
                    <button type="button" @click="writing = true" aria-haspopup="dialog" class="inline-flex h-12 items-center justify-center gap-2 rounded-md bg-brand-600 px-8 text-base font-semibold text-white transition-colors hover:bg-brand-700">
                        <x-lucide-pen-line class="h-4 w-4" />
                        {{ $review['write'] }}
                    </button>
                </div>
            </div>

            <div x-show="writing" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-900/50 p-4" @keydown.escape.window="writing = false" role="dialog" aria-modal="true">
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl sm:p-8" @click.outside="writing = false">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="font-display text-2xl font-bold text-slate-900">{{ $review['write'] }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $review['writeText'] }}</p>
                        </div>
                        <button type="button" @click="writing = false" aria-label="Close" class="rounded p-1 text-slate-400 hover:bg-slate-100"><x-lucide-x class="h-5 w-5" /></button>
                    </div>

                    <form method="POST" action="{{ locale_route('doctors.reviews.store', ['doctor' => $doctor->slug]) }}" class="mt-6 space-y-5">
                        @csrf
                        <fieldset>
                            <legend class="text-sm font-semibold text-slate-800">{{ $review['rating'] }}</legend>
                            <div class="mt-3 flex items-center gap-1.5" @mouseleave="hover = 0">
                                @foreach (range(1, 5) as $value)
                                    <label class="cursor-pointer rounded p-0.5 transition-transform hover:scale-110" @mouseenter="hover = {{ $value }}">
                                        <input type="radio" name="rating" value="{{ $value }}" x-model.number="rating" class="sr-only" required>
                                        <x-lucide-star class="h-10 w-10 transition-colors" ::class="(hover || rating) >= {{ $value }} ? 'fill-accent-500 text-accent-500' : 'text-slate-300'" />
                                    </label>
                                @endforeach
                                <span class="ml-3 text-base font-medium text-slate-700" x-text="(hover || rating) > 0 ? labels[(hover || rating) - 1] : ''"></span>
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
                                <p class="mt-2 line-clamp-3 flex-1 text-sm leading-6 text-slate-700">{{ $item->comment }}</p>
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

    @if ($articles)
        <x-doctor.site-section id="articles" :eyebrow="ui('doctorSite.articles.eyebrow')" :title="ui('doctorSite.articles.title', ['name' => $name])" class="border-t border-slate-200 bg-white">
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

    <section class="bg-brand-600">
        <div class="mx-auto flex max-w-site flex-col gap-6 px-4 py-14 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div>
                <h2 class="font-display text-3xl font-bold tracking-tight text-white sm:text-4xl">{{ ui('doctorSite.cta.title', ['name' => $name]) }}</h2>
                <p class="mt-2 text-base text-brand-50">{{ $copy['cta']['text'] }}</p>
            </div>
            <a href="{{ $book() }}" class="inline-flex h-12 shrink-0 items-center gap-2 rounded-md bg-white px-7 text-base font-semibold text-brand-700 hover:bg-brand-50">
                <x-lucide-calendar-days class="h-5 w-5" />
                {{ ui('common.makeAppointment') }}
            </a>
        </div>
    </section>
</x-layouts.doctor>
