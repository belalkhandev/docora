<x-layouts.public>
    <div class="bg-white">
    <section class="border-b border-slate-200">
        <div class="mx-auto grid max-w-site gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.4fr_1fr] lg:items-center lg:gap-20 lg:px-8">
            <div data-reveal>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['hero']['eyebrow'] }}</p>
                <h1 class="mt-3 font-display text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-6xl sm:leading-[1.05]">{{ $copy['hero']['title'] }}</h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">{{ $copy['hero']['description'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button size="lg" :href="locale_route('register')">{{ $copy['hero']['cta'] }}</x-ui.button>
                    <x-ui.button size="lg" variant="secondary" href="#pricing">{{ $copy['hero']['secondary'] }}</x-ui.button>
                </div>
            </div>
            <dl data-stagger class="border-t border-slate-300">
                @foreach ($copy['hero']['facts'] as $fact)
                    <div data-stagger-item class="flex items-baseline gap-5 border-b border-slate-200 py-5">
                        <dt class="order-2 text-sm leading-6 text-slate-600">{{ $fact['label'] }}</dt>
                        <dd class="order-1 w-28 shrink-0 font-display text-3xl font-bold text-brand-700">{{ $fact['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <x-landing.section id="how-to-join" :eyebrow="$copy['steps']['eyebrow']" :title="$copy['steps']['title']">
        <ol data-stagger class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($copy['steps']['items'] as $index => $step)
                <li data-stagger-item class="border-t-2 border-brand-800 pt-6">
                    <span class="font-display text-4xl font-bold text-brand-600">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                    <h3 class="mt-4 font-display text-xl font-bold text-slate-900">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $step['description'] }}</p>
                </li>
            @endforeach
        </ol>
    </x-landing.section>

    <x-landing.section id="pricing" :eyebrow="$copy['plans']['eyebrow']" :title="$copy['plans']['title']" :description="$copy['plans']['description']" class="border-t border-slate-200 bg-slate-50">
        <div data-stagger class="grid gap-6 lg:grid-cols-3">
            @foreach ($copy['plans']['items'] as $plan)
                @php($featured = $loop->last)
                <article data-stagger-item @class(['flex flex-col rounded-xl border bg-white p-7', 'border-brand-600 ring-1 ring-brand-600' => $featured, 'border-slate-200' => ! $featured])>
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-display text-xl font-bold text-slate-900">{{ $plan['name'] }}</h3>
                        @if ($featured)
                            <span class="shrink-0 rounded-full bg-brand-600 px-2.5 py-1 text-xs font-semibold text-white">{{ $copy['plans']['featured'] }}</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $plan['description'] }}</p>
                    <p class="mt-6 flex items-baseline gap-2">
                        <span class="font-display text-5xl font-bold tracking-tight text-slate-900">{{ $plan['price'] }}</span>
                        <span class="text-sm font-medium text-slate-500">{{ $plan['period'] }}</span>
                    </p>
                    <ul class="mt-6 flex-1 space-y-3 border-t border-slate-200 pt-6 text-sm leading-6">
                        @foreach ($plan['features'] as $feature)
                            <li class="flex gap-3 text-slate-700"><x-lucide-check class="mt-1 h-4 w-4 shrink-0 text-brand-600" />{{ $feature }}</li>
                        @endforeach
                        @foreach ($plan['excluded'] as $feature)
                            <li class="flex gap-3 text-slate-400"><x-lucide-x class="mt-1 h-4 w-4 shrink-0" />{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <x-ui.button size="lg" :variant="$featured ? 'primary' : 'secondary'" :href="locale_route('register')" class="mt-8 w-full">{{ $copy['plans']['cta'] }}</x-ui.button>
                </article>
            @endforeach
        </div>
        <p class="mt-6 text-sm text-slate-500">{{ $copy['plans']['note'] }}</p>
    </x-landing.section>

    <x-landing.section id="sms" :eyebrow="$copy['sms']['eyebrow']" :title="$copy['sms']['title']" :description="$copy['sms']['description']" class="border-t border-slate-200">
        <div class="grid gap-12 lg:grid-cols-[1fr_1.4fr] lg:gap-20">
            <div data-reveal>
                <dl class="border-t border-slate-300">
                    @foreach ($copy['sms']['rates'] as $rate)
                        <div class="border-b border-slate-200 py-6">
                            <dt class="font-display text-lg font-bold text-slate-900">{{ $rate['name'] }}</dt>
                            <dd class="mt-2 flex items-baseline gap-2">
                                <span class="font-display text-4xl font-bold tracking-tight text-brand-700">{{ $rate['price'] }}</span>
                                <span class="text-sm font-medium text-slate-500">{{ $rate['unit'] }}</span>
                            </dd>
                            <dd class="mt-2 text-sm leading-6 text-slate-600">{{ $rate['description'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-6 text-sm leading-6 text-slate-600">{{ $copy['sms']['parts'] }}</p>
            </div>
            <div>
                <h3 data-reveal class="font-display text-2xl font-bold text-slate-900">{{ $copy['sms']['whenTitle'] }}</h3>
                <dl data-stagger class="mt-6 grid gap-x-10 sm:grid-cols-2">
                    @foreach ($copy['sms']['when'] as $index => $item)
                        <div data-stagger-item class="border-t border-slate-200 py-5">
                            <dt class="flex items-baseline gap-3">
                                <span class="font-display text-sm text-slate-400">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                                <span class="font-display text-lg font-bold text-slate-900">{{ $item['title'] }}</span>
                            </dt>
                            <dd class="mt-1 pl-8 text-sm leading-6 text-slate-600">{{ $item['description'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <ul data-reveal class="mt-2 space-y-2 border-t border-slate-200 pt-6 text-sm leading-6 text-slate-700">
                    <li class="flex gap-3"><x-lucide-check class="mt-1 h-4 w-4 shrink-0 text-brand-600" />{{ $copy['sms']['control'] }}</li>
                    <li class="flex gap-3"><x-lucide-check class="mt-1 h-4 w-4 shrink-0 text-brand-600" />{{ $copy['sms']['free'] }}</li>
                </ul>
            </div>
        </div>
    </x-landing.section>

    <x-landing.section id="included" :eyebrow="$copy['extras']['eyebrow']" :title="$copy['extras']['title']" class="border-t border-slate-200 bg-slate-50">
        <div data-stagger class="grid gap-10 md:grid-cols-3 md:gap-8">
            @foreach ($copy['extras']['items'] as $item)
                <div data-stagger-item class="border-t-2 border-brand-800 pt-6">
                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="h-7 w-7 text-brand-600" />
                    <h3 class="mt-5 font-display text-2xl font-bold text-slate-900">{{ $item['title'] }}</h3>
                    <p class="mt-2 max-w-sm text-base leading-7 text-slate-600">{{ $item['description'] }}</p>
                </div>
            @endforeach
        </div>
    </x-landing.section>

    <x-landing.section id="faq" :eyebrow="$copy['faq']['eyebrow']" :title="$copy['faq']['title']" class="border-t border-slate-200">
        <div class="max-w-4xl border-t border-slate-300">
            @foreach ($copy['faq']['items'] as $item)
                <details class="group border-b border-slate-200">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-display text-xl font-bold text-slate-900 [&::-webkit-details-marker]:hidden">
                        {{ $item['question'] }}
                        <x-lucide-plus class="h-5 w-5 shrink-0 text-slate-400 transition-transform group-open:rotate-45" />
                    </summary>
                    <p class="max-w-2xl pb-6 text-base leading-7 text-slate-600">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </x-landing.section>

    <section class="bg-brand-800">
        <div class="mx-auto flex max-w-site flex-col gap-8 px-4 py-16 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:py-20">
            <h2 class="max-w-2xl font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-5xl sm:leading-tight">{{ $copy['cta']['title'] }} <span class="text-brand-200">{{ $copy['cta']['titleAccent'] }}</span></h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ locale_route('register') }}" class="inline-flex h-12 items-center rounded-md bg-white px-6 text-sm font-semibold text-brand-900 hover:bg-brand-50">{{ $copy['cta']['register'] }}</a>
                <a href="{{ locale_route('login') }}" class="inline-flex h-12 items-center rounded-md border border-brand-500 px-6 text-sm font-semibold text-white hover:bg-brand-700">{{ $copy['cta']['login'] }}</a>
            </div>
        </div>
    </section>
    </div>
</x-layouts.public>
