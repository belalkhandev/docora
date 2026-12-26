<x-layouts.public>
    <div class="bg-white">
        <section class="border-b border-slate-200 bg-paper">
            <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
                <h1 class="font-display text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-5xl">{{ $copy['title'] }}</h1>
                <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-600">{{ $copy['description'] }}</p>
                <p class="mt-4 text-sm text-slate-500">{{ $copy['updated'] }}</p>
            </div>
        </section>

        <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="max-w-3xl space-y-10">
                @foreach ($copy['sections'] as $section)
                    <section @isset($section['id']) id="{{ $section['id'] }}" class="scroll-mt-24" @endisset>
                        <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-slate-900">{{ $section['title'] }}</h2>
                        @foreach ($section['text'] ?? [] as $paragraph)
                            <p class="mt-3 text-base leading-7 text-slate-700">{{ $paragraph }}</p>
                        @endforeach
                        @if (isset($section['list']))
                            <ul class="mt-3 list-disc space-y-2 pl-5 text-base leading-7 text-slate-700 marker:text-brand-500">
                                @foreach ($section['list'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach

                <section class="border-t border-slate-200 pt-8">
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-slate-900">{{ $copy['contactTitle'] }}</h2>
                    <p class="mt-3 text-base leading-7 text-slate-700">{{ $copy['contactText'] }}</p>
                    <address class="mt-4 space-y-2 text-base not-italic text-slate-700">
                        <p><a href="mailto:{{ $contact['support_email'] }}" class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700">{{ $contact['support_email'] }}</a></p>
                        <p><a href="tel:{{ $contact['support_phone'] }}" class="font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700">{{ $contact['support_phone'] }}</a></p>
                        @if ($contact['address'])
                            <p>{{ $contact['address'] }}</p>
                        @endif
                    </address>
                </section>
            </div>
        </div>
    </div>
</x-layouts.public>
