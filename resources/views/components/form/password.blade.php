@props(['name', 'invalid' => false, 'size' => 'md'])

<div x-data="{ shown: false }" class="relative">
    <input
        id="{{ $attributes->get('id', $name) }}"
        name="{{ $name }}"
        type="password"
        x-bind:type="shown ? 'text' : 'password'"
        {{ $attributes->except('id')->class([$size === 'lg' ? 'h-11' : 'h-10', 'w-full rounded-md border border-slate-200 bg-white pl-3 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20', 'border-rose-400' => $invalid]) }}
    >
    <button
        type="button"
        @click="shown = ! shown"
        aria-label="Show password"
        x-bind:aria-label="shown ? 'Hide password' : 'Show password'"
        x-bind:aria-pressed="shown"
        class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-md text-slate-400 hover:text-slate-700 focus-visible:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/20"
    >
        <x-lucide-eye x-show="! shown" class="h-4 w-4" />
        <x-lucide-eye-off x-show="shown" x-cloak class="h-4 w-4" />
    </button>
</div>
