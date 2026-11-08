@props(['name', 'label', 'hint' => null, 'checked' => false])

<label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 transition-colors has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50/40">
    <span class="min-w-0">
        <span class="block text-sm font-semibold text-slate-900">{{ $label }}</span>
        @if ($hint)<span class="mt-0.5 block text-xs leading-5 text-slate-500">{{ $hint }}</span>@endif
    </span>
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="peer sr-only">
    <span aria-hidden="true" class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-slate-300 transition-colors after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/40"></span>
</label>
