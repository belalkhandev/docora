@props(['copy', 'href'])

<section class="bg-brand-800">
    <div class="mx-auto flex max-w-site flex-col gap-8 px-4 py-16 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:py-20">
        <h2 class="max-w-2xl font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-5xl sm:leading-tight">{{ $copy['title'] }} <span class="text-brand-200">{{ $copy['titleAccent'] }}</span></h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ $href }}" class="inline-flex h-12 items-center rounded-md bg-white px-6 text-sm font-semibold text-brand-900 hover:bg-brand-50">{{ $copy['register'] }}</a>
            <a href="{{ locale_route('login', ['as' => 'doctor']) }}" class="inline-flex h-12 items-center rounded-md border border-brand-500 px-6 text-sm font-semibold text-white hover:bg-brand-700">{{ $copy['login'] }}</a>
        </div>
    </div>
</section>
