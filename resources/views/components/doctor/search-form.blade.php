@props(['areas', 'specialties', 'values' => []])

@php
    $field = 'relative border-b border-slate-200 md:border-b-0 md:border-r';
    $label = 'pointer-events-none absolute left-11 top-2.5 text-[0.65rem] font-semibold uppercase tracking-[0.12em] text-slate-500';
    $control = 'h-16 w-full appearance-none bg-transparent pb-2 pl-11 pr-4 pt-7 text-sm font-medium text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:bg-brand-50/60 focus:outline-none';
    $icon = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-brand-700';
    $cities = collect($areas)->pluck('city')->unique()->values();
@endphp

<form action="{{ locale_route('doctors.index') }}" {{ $attributes->class(['grid overflow-hidden rounded-lg border border-slate-300 bg-white md:grid-cols-[1fr_1fr_1.3fr_auto]']) }}>
    @if (! empty($values['near']))
        <input type="hidden" name="near" value="{{ $values['near'] }}">
    @endif
    <div class="{{ $field }}">
        <x-lucide-map-pin class="{{ $icon }}" />
        <label for="search-area" class="{{ $label }}">{{ ui('search.area') }}</label>
        <select id="search-area" name="area" class="{{ $control }}">
            <option value="">{{ ui('search.allAreas') }}</option>
            @foreach ($cities as $city)
                <optgroup label="{{ $city }}">
                    @foreach (collect($areas)->where('city', $city) as $area)
                        <option value="{{ $area->slug }}" @selected(($values['area'] ?? '') === $area->slug)>{{ $area->name }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="{{ $field }}">
        <x-lucide-stethoscope class="{{ $icon }}" />
        <label for="search-specialty" class="{{ $label }}">{{ ui('search.specialty') }}</label>
        <select id="search-specialty" name="specialty" class="{{ $control }}">
            <option value="">{{ ui('search.allSpecialties') }}</option>
            @foreach ($specialties as $specialty)
                <option value="{{ $specialty->slug }}" @selected(($values['specialty'] ?? '') === $specialty->slug)>{{ $specialty->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="{{ $field }}">
        <x-lucide-search class="{{ $icon }}" />
        <label for="search-query" class="{{ $label }}">{{ ui('search.doctorOrService') }}</label>
        <input id="search-query" type="search" name="q" value="{{ $values['q'] ?? '' }}" placeholder="{{ ui('search.placeholder') }}" class="{{ $control }}">
    </div>
    <div class="p-2">
        <x-ui.button type="submit" class="h-12 w-full px-7 md:h-full">{{ ui('search.button') }}</x-ui.button>
    </div>
</form>
