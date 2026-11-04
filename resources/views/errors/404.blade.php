<x-layouts.public>
    <section class="mx-auto max-w-xl px-4 py-24 text-center">
        <p class="text-6xl font-bold text-brand-600">404</p>
        <h1 class="mt-4 text-2xl font-semibold">{{ __('site::messages.not_found_title') }}</h1>
        <p class="mt-2 text-slate-600">{{ __('site::messages.not_found_body') }}</p>
        <a href="{{ locale_route('home') }}" class="mt-6 inline-block rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('site::messages.home') }}</a>
    </section>
</x-layouts.public>
