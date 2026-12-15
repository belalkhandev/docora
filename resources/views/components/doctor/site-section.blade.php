@props(['id' => null, 'eyebrow', 'title', 'action' => null])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class(['scroll-mt-20 py-10 sm:py-20 lg:scroll-mt-28']) }}>
    <div class="mx-auto max-w-site px-4 sm:px-6 lg:px-8">
        <div data-reveal class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $eyebrow }}</p>
                <h2 class="mt-2 break-words font-display text-2xl font-bold tracking-tight text-slate-900 sm:mt-3 sm:text-4xl">{{ $title }}</h2>
            </div>
            {{ $action }}
        </div>
        <div data-reveal data-delay="0.1" class="mt-6 sm:mt-10">{{ $slot }}</div>
    </div>
</section>
