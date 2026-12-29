@props(['items'])

<section class="border-b border-slate-200">
    <div data-stagger class="mx-auto grid max-w-site gap-6 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        @foreach ($items as $pillar)
            <div data-stagger-item class="flex items-start gap-4">
                <span @class(['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', 'bg-brand-100 text-brand-800' => ! $loop->last, 'bg-accent-100 text-accent-700' => $loop->last])>
                    <x-dynamic-component :component="'lucide-'.$pillar['icon']" class="h-5 w-5" />
                </span>
                <div>
                    <p class="font-display text-base font-bold text-slate-900">{{ $pillar['title'] }}</p>
                    <p class="mt-0.5 text-sm leading-6 text-slate-600">{{ $pillar['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
