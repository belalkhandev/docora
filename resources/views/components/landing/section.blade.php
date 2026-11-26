@props(['id' => null, 'eyebrow' => null, 'title', 'description' => null, 'action' => null, 'inlineAction' => false])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->class(['scroll-mt-24 py-12 sm:py-20 lg:py-24']) }}>
    <div class="mx-auto max-w-site px-4 sm:px-6 lg:px-8">
        <div data-reveal @class(['flex gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-5', 'flex-row items-end justify-between' => $inlineAction, 'flex-col' => ! $inlineAction])>
            <div class="min-w-0 max-w-2xl">
                @if ($eyebrow)
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $eyebrow }}</p>
                @endif
                <h2 class="mt-3 font-display text-2xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.6rem]">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-3 text-base leading-7 text-slate-600 sm:mt-4">{{ $description }}</p>
                @endif
            </div>
            @if ($action)
                <div @class(['shrink-0' => $inlineAction])>{{ $action }}</div>
            @endif
        </div>
        <div class="mt-8 sm:mt-12">{{ $slot }}</div>
    </div>
</section>
