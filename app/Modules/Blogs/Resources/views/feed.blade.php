<x-layouts.public>
    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-site px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
            <h1 class="max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ __('blogs::messages.feed_title') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-8 text-slate-600">{{ __('blogs::messages.feed_description') }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-site px-4 py-14 sm:px-6 lg:px-8">
        @if ($posts->count() > 0)
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <x-blog.card :post="$post" />
                @endforeach
            </div>
            <div class="mt-10">{{ $posts->links() }}</div>
        @else
            <p class="text-base text-slate-600">{{ __('blogs::messages.none') }}</p>
        @endif
    </div>
</x-layouts.public>
