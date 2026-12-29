@props(['name', 'label', 'type' => 'text', 'value' => null, 'size' => 'md', 'icon' => null])

<div class="space-y-1.5">
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <div class="relative">
        @if ($icon)
            <x-dynamic-component :component="'lucide-'.$icon" class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
        @endif
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ $type === 'password' ? '' : old($name, $value) }}"
            {{ $attributes->class([$icon ? 'pl-11 pr-3' : 'px-3', 'w-full rounded-md border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 disabled:bg-slate-50 disabled:text-slate-400', ['md' => 'h-10', 'lg' => 'h-11', 'xl' => 'h-12'][$size], 'border-rose-400' => $errors->has($name)]) }}
        >
    </div>
    @error($name)
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
