{{-- Icon-only cycle button: dark -> light -> system -> dark. Shows the current mode. --}}
@php
    $labels = ['dark' => ui('header.themeDark'), 'light' => ui('header.themeLight'), 'system' => ui('header.themeSystem')];
@endphp
<button type="button"
    x-data="{ mode: window.docoraTheme ? window.docoraTheme.get() : 'system', labels: @js($labels), order: ['dark', 'light', 'system'],
        cycle() { this.mode = this.order[(this.order.indexOf(this.mode) + 1) % this.order.length]; window.docoraTheme && window.docoraTheme.set(this.mode); } }"
    @click="cycle()"
    :aria-label="labels[mode]" :title="labels[mode]"
    class="inline-flex h-10 w-10 items-center md:h-6 md:w-6 justify-center rounded text-brand-100 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
    <x-lucide-moon x-show="mode === 'dark'" x-cloak class="h-3.5 w-3.5" />
    <x-lucide-sun x-show="mode === 'light'" x-cloak class="h-3.5 w-3.5" />
    <x-lucide-monitor x-show="mode === 'system'" class="h-3.5 w-3.5" />
</button>
