@props(['id' => null, 'eyebrow', 'title', 'action' => null])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class(['scroll-mt-28 py-16 sm:py-20']) }}>
    <div class="mx-auto max-w-site px-4 sm:px-6 lg:px-8">
        <div data-reveal class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $eyebrow }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $title }}</h2>
            </div>
            {{ $action }}
        </div>
        <div data-reveal data-delay="0.1" class="mt-10">{{ $slot }}</div>
    </div>
</section>
