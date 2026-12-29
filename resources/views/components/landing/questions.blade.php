@props(['copy'])

<x-landing.section id="faq" :eyebrow="$copy['eyebrow']" :title="$copy['title']" class="border-t border-slate-200">
    <div class="max-w-4xl border-t border-slate-300">
        @foreach ($copy['items'] as $item)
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
