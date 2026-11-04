@props(['post'])

<article class="group flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white transition-colors hover:border-brand-600">
    <a href="{{ $post->url }}" class="relative block aspect-[16/9] bg-brand-50" tabindex="-1" aria-hidden="true">
        @if ($post->cover_image_url)
            <img src="{{ $post->cover_image_url }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
        @else
            <span class="absolute inset-0 flex items-center justify-center text-brand-300"><x-lucide-book-open-text class="h-12 w-12" stroke-width="1.25" /></span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-6">
        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-brand-700">{{ $post->category }}</p>
        <h3 class="mt-2 font-display text-xl font-bold leading-snug text-slate-900"><a href="{{ $post->url }}" class="group-hover:text-brand-700">{{ $post->title }}</a></h3>
        <p class="mt-3 line-clamp-3 flex-1 text-sm leading-6 text-slate-600">{{ $post->excerpt }}</p>
        <p class="mt-5 text-xs text-slate-500">{{ ui_date($post->published_at) }} · {{ ui('common.minRead', ['count' => ui_number($post->read_minutes)]) }}</p>
    </div>
</article>
