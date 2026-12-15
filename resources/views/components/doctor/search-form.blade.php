@props(['areas', 'specialties', 'values' => [], 'id' => 'search', 'variant' => 'bar'])

@php
    $compact = $variant === 'compact';
    $field = $compact ? 'relative min-w-0 border border-slate-200 bg-white shadow-sm shadow-brand-900/5' : 'relative border-b border-slate-200 md:border-b-0 md:border-r';
    $label = 'pointer-events-none absolute left-[3.75rem] top-2.5 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-slate-500 max-md:text-[0.7rem]';
    $control = 'h-16 w-full appearance-none bg-transparent pb-2 pl-[3.75rem] pr-4 pt-7 text-base font-medium text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-brand-50/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-600 md:text-sm';
    $icon = 'pointer-events-none absolute left-3 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100';
    $specialtyOptions = collect($specialties)->pluck('name', 'slug')->all();
@endphp

<form action="{{ locale_route('doctors.index') }}" {{ $attributes->class([$compact ? 'relative z-30 grid grid-cols-2 gap-y-3' : 'relative z-30 grid grid-cols-1 rounded-lg border border-slate-300 bg-white md:grid-cols-[1fr_1fr_1.3fr_auto]']) }}>
    @if (! empty($values['near']))
        <input type="hidden" name="near" value="{{ $values['near'] }}">
    @endif
    <div @class([$field, 'md:rounded-l-lg' => ! $compact, 'rounded-l-xl' => $compact])>
        <span class="{{ $icon }}"><x-lucide-map-pin class="h-[18px] w-[18px]" /></span>
        <span class="{{ $label }}">{{ ui('search.area') }}</span>
        <x-doctor.area-picker :areas="$areas" :area="$values['area'] ?? null" :city="$values['city'] ?? null" variant="bar" />
    </div>
    <div @class([$field, 'rounded-r-xl border-l-0' => $compact])>
        <span class="{{ $icon }}"><x-lucide-stethoscope class="h-[18px] w-[18px]" /></span>
        <span class="{{ $label }}">{{ ui('search.specialty') }}</span>
        <x-form.dropdown name="specialty" :options="$specialtyOptions" :value="$values['specialty'] ?? null" :placeholder="ui('search.allSpecialties')" searchable clearable variant="bar" :search-placeholder="ui('home.specialties.specialtySearch')" :empty-text="ui('home.specialties.areaNone')" />
    </div>
    <div @class([$field, 'col-span-2 rounded-xl pr-[8.5rem]' => $compact])>
        <span class="{{ $icon }}"><x-lucide-search class="h-[18px] w-[18px]" /></span>
        <label for="{{ $id }}-query" class="{{ $label }}">{{ ui('search.doctorOrService') }}</label>
        <input id="{{ $id }}-query" type="search" name="q" value="{{ $values['q'] ?? '' }}" placeholder="{{ ui('search.placeholder') }}" class="{{ $control }}">
    </div>
    @if ($compact)
        <x-ui.button type="submit" class="absolute bottom-[7px] right-[7px] h-[3.25rem]! w-[7.75rem] rounded-lg! text-sm!"><x-lucide-search class="h-4 w-4" />{{ ui('search.button') }}</x-ui.button>
    @else
        <div class="p-2">
            <x-ui.button type="submit" class="h-12 w-full px-7 md:h-full">{{ ui('search.button') }}</x-ui.button>
        </div>
    @endif
</form>
