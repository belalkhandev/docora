@props(['value', 'size' => 'h-4 w-4'])

<span {{ $attributes->class(['inline-flex items-center gap-0.5']) }} role="img" aria-label="{{ number_format($value, 1) }} / 5">
    @foreach (range(1, 5) as $position)
        @php($fill = max(0, min(1, $value - ($position - 1))))
        <span class="relative inline-block {{ $size }}">
            <x-lucide-star class="absolute inset-0 text-slate-300 {{ $size }}" />
            <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill * 100 }}%">
                <x-lucide-star class="fill-accent-500 text-accent-500 {{ $size }}" />
            </span>
        </span>
    @endforeach
</span>
