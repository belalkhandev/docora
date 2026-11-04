@props(['id' => null, 'eyebrow' => null, 'title', 'description' => null, 'action' => null])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class(['scroll-mt-24 py-16 sm:py-24']) }}>
    <div class="mx-auto max-w-site px-4 sm:px-6 lg:px-8">
        <div data-reveal class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                @if ($eyebrow)
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $eyebrow }}</p>
                @endif
                <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.6rem]">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-4 text-base leading-7 text-slate-600">{{ $description }}</p>
                @endif
            </div>
            {{ $action }}
        </div>
        <div class="mt-10 sm:mt-12">{{ $slot }}</div>
    </div>
</section>
