@props(['url' => null, 'label'])

<div {{ $attributes->class(['relative aspect-video overflow-hidden rounded-2xl bg-brand-950 shadow-2xl shadow-brand-900/20']) }}>
    @if ($url && preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $url))
        <video src="{{ $url }}" controls preload="metadata" playsinline class="absolute inset-0 h-full w-full object-cover" aria-label="{{ $label }}"></video>
    @elseif ($url)
        <iframe src="{{ $url }}" title="{{ $label }}" loading="lazy" allow="accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen class="absolute inset-0 h-full w-full border-0"></iframe>
    @else
        <div class="absolute inset-0 flex flex-col items-center justify-center gap-4 px-6 text-center">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white text-brand-700"><x-lucide-play class="ml-1 h-8 w-8 fill-current" /></span>
            <span class="text-sm font-semibold text-brand-200">{{ $label }}</span>
        </div>
    @endif
</div>
