@php
    $icons = ['hospital' => 'hospital', 'clinic' => 'house-plus', 'consultation' => 'stethoscope', 'diagnostic' => 'microscope', 'pharmacy' => 'store', 'pharma' => 'pill', 'other' => 'building-2'];
    $screen = $copy['hero']['screen'];
    $bill = $copy['bills']['panel'];
    $apply = locale_route('organizations.apply');
@endphp

<x-layouts.public>
    <div class="bg-white">
    <section class="border-b border-slate-200 bg-paper">
        <div class="mx-auto grid max-w-site gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:items-center lg:gap-16 lg:px-8">
            <div data-reveal>
                <h1 class="font-display text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-6xl sm:leading-[1.1]">{{ $copy['hero']['title'] }}</h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">{{ $copy['hero']['description'] }}</p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <x-ui.button size="lg" :href="$apply">{{ $copy['hero']['cta'] }}</x-ui.button>
                    <x-ui.button size="lg" variant="secondary" href="#pricing">{{ $copy['hero']['secondary'] }}</x-ui.button>
                </div>
            </div>
            <div data-reveal class="rounded-2xl bg-brand-950 p-5 text-white shadow-2xl shadow-brand-900/20 sm:p-7">
                <div class="flex items-center justify-between gap-4 border-b border-brand-800 pb-4">
                    <span class="inline-flex items-center gap-2.5 font-display text-base font-bold"><x-lucide-monitor class="h-5 w-5 text-brand-300" />{{ $screen['title'] }}</span>
                    <span class="text-sm font-semibold text-brand-300">{{ $screen['now'] }}</span>
                </div>
                @foreach ($screen['rows'] as $row)
                    <div class="flex items-center justify-between gap-4 border-b border-brand-900 py-4 last:border-b-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-lg font-semibold">{{ $row['name'] }}</p>
                            <p class="truncate text-sm text-brand-300">{{ $row['room'] }}</p>
                        </div>
                        <span class="font-display text-4xl font-bold tabular-nums sm:text-5xl">{{ $row['serial'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-landing.pillars :items="$copy['pillars']" />

    <x-landing.section id="types" :eyebrow="$copy['types']['eyebrow']" :title="$copy['types']['title']" :description="$copy['types']['description']">
        <ul data-stagger class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:gap-5">
            @foreach ($types as $type)
                <li data-stagger-item class="sm:last:col-span-2">
                    <a href="{{ locale_route('organizations.apply', ['type' => $type->value]) }}" class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-6 transition-colors hover:border-brand-600 hover:bg-brand-50/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                        <x-dynamic-component :component="'lucide-'.$icons[$type->value]" class="h-8 w-8 text-brand-700" stroke-width="1.6" />
                        <span class="mt-4 font-display text-lg font-bold text-slate-900">{{ $type->localizedLabel() }}</span>
                        <span class="mt-1.5 text-sm leading-6 text-slate-600">{{ $copy['types']['items'][$type->value] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-landing.section>

    <section class="border-t border-slate-200 pt-16 sm:pt-24">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <x-landing.feature-text :copy="$copy['desk']" />
            <x-landing.serial-panel :panel="$copy['desk']['panel']" />
        </div>
    </section>

    <section class="py-16 sm:py-24">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <div data-reveal class="order-2 mx-auto w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10 lg:order-1">
                <div class="flex items-center justify-between border-b border-slate-100 bg-paper px-6 py-4">
                    <span class="font-display text-base font-bold text-slate-900">{{ $bill['title'] }}</span>
                    <span class="text-sm font-semibold text-slate-500">{{ $bill['tag'] }}</span>
                </div>
                <dl class="px-6 py-2 text-sm">
                    @foreach ($bill['rows'] as $row)
                        <div class="flex justify-between gap-4 border-b border-slate-100 py-3.5">
                            <dt class="text-slate-700">{{ $row['name'] }}</dt>
                            <dd class="font-semibold tabular-nums text-slate-900">{{ $row['amount'] }}</dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between gap-4 py-4 text-base font-bold text-slate-900">
                        <dt>{{ $bill['paid']['name'] }}</dt>
                        <dd class="tabular-nums">{{ $bill['paid']['amount'] }}</dd>
                    </div>
                </dl>
                <p class="flex items-center gap-2.5 bg-emerald-50 px-6 py-4 text-sm font-semibold text-emerald-700"><x-lucide-flask-conical class="h-5 w-5 shrink-0" />{{ $bill['status'] }}</p>
            </div>
            <x-landing.feature-text :copy="$copy['bills']" class="order-1 lg:order-2" />
        </div>
    </section>

    <section class="border-y border-slate-200 bg-paper">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <x-landing.feature-text :copy="$copy['team']" />
            <div data-reveal class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10">
                <p class="border-b border-slate-100 px-6 py-4 font-display text-base font-bold text-slate-900">{{ $copy['team']['panel']['title'] }}</p>
                <ul>
                    @foreach ($copy['team']['panel']['rows'] as $role)
                        <li class="flex items-center gap-4 border-b border-slate-100 px-6 py-4 last:border-b-0">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-dynamic-component :component="'lucide-'.$role['icon']" class="h-5 w-5" /></span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $role['name'] }}</p>
                                <p class="text-sm text-slate-600">{{ $role['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <x-landing.steps :copy="$copy['steps']" />

    <x-landing.section id="pricing" :eyebrow="$copy['plans']['eyebrow']" :title="$copy['plans']['title']" :description="$copy['plans']['description']" class="border-t border-slate-200 bg-paper">
        <div data-stagger class="grid max-w-4xl gap-6 md:grid-cols-2">
            @foreach ($plans as $plan)
                <x-landing.plan :plan="$plan" :href="$apply" :featured="$loop->last">
                    @if ($plan['tiers'])
                        <ul class="mt-4 space-y-1 text-sm font-medium text-brand-700">
                            @foreach ($plan['tiers'] as $tier)
                                <li>{{ $tier }}</li>
                            @endforeach
                        </ul>
                    @endif
                </x-landing.plan>
            @endforeach
        </div>
    </x-landing.section>

    <x-landing.questions :copy="$copy['faq']" />

    <x-landing.closing :copy="$copy['cta']" :href="$apply" />
    </div>
</x-layouts.public>
