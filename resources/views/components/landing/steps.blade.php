@props(['copy'])

<x-landing.section id="how-to-join" :eyebrow="$copy['eyebrow']" :title="$copy['title']">
    <div class="relative">
        <div class="absolute bottom-6 left-6 top-6 w-0.5 bg-brand-100 lg:bottom-auto lg:left-6 lg:right-6 lg:top-6 lg:h-0.5 lg:w-auto" aria-hidden="true"></div>
        <ol data-stagger class="relative grid gap-10 lg:grid-cols-5 lg:gap-6">
            @foreach ($copy['items'] as $index => $step)
                <li data-stagger-item class="flex gap-5 lg:block">
                    <span @class(['relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-2 border-brand-600 font-display text-lg font-bold', 'bg-brand-700 text-white' => $loop->last, 'bg-white text-brand-700' => ! $loop->last])>{{ ui_number($index + 1) }}</span>
                    <div class="lg:mt-5">
                        <h3 class="font-display text-lg font-bold leading-snug text-slate-900">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-7 text-slate-600">{{ $step['description'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-landing.section>
