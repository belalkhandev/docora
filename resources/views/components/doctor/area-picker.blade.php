@props(['areas', 'selected' => null, 'name' => 'area'])

@php
    $options = collect($areas)->map(fn ($area): array => [
        'slug' => $area->slug,
        'name' => $area->name,
        'city' => $area->city,
        'count' => ui_number($area->doctors_count),
    ])->values()->all();
@endphp

<div
    x-data="{
        open: false,
        query: '',
        value: @js($selected),
        active: 0,
        options: @js($options),
        get current() { return this.options.find((o) => o.slug === this.value) },
        get filtered() {
            const q = this.query.trim().toLowerCase();
            return q === '' ? this.options : this.options.filter((o) => (o.name + ' ' + o.city).toLowerCase().includes(q));
        },
        get groups() {
            const map = {};
            this.filtered.forEach((o) => { (map[o.city] ||= []).push(o); });
            return Object.entries(map);
        },
        toggle() {
            this.open = ! this.open;
            if (this.open) { this.query = ''; this.active = 0; this.$nextTick(() => this.$refs.search.focus()); }
        },
        pick(slug) { this.value = slug; this.open = false; },
        move(step) {
            const total = this.filtered.length;
            if (total === 0) return;
            this.active = (this.active + step + total) % total;
            this.$nextTick(() => this.$refs.list.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }));
        },
        choose() { const o = this.filtered[this.active]; if (o) this.pick(o.slug); },
    }"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
    class="relative"
>
    <input type="hidden" name="{{ $name }}" :value="value ?? ''" :disabled="! value">

    <button type="button" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" class="flex h-11 w-full items-center gap-2 rounded-lg border bg-white pl-3 pr-2 text-left text-sm transition-colors" :class="open ? 'border-brand-600' : 'border-slate-300 hover:border-slate-400'">
        <x-lucide-map-pin class="h-4 w-4 shrink-0 text-brand-700" />
        <span class="min-w-0 flex-1 truncate" :class="current ? 'font-medium text-slate-900' : 'text-slate-400'" x-text="current ? current.name + ', ' + current.city : @js(ui('search.allAreas'))"></span>
        <span x-show="value" x-cloak role="button" tabindex="0" @click.stop="pick(null)" @keydown.enter.stop.prevent="pick(null)" aria-label="{{ ui('home.specialties.clear') }}" class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700"><x-lucide-x class="h-4 w-4" /></span>
        <x-lucide-chevron-down class="h-4 w-4 shrink-0 text-slate-400 transition-transform" ::class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.120ms class="absolute left-0 right-0 top-full z-30 mt-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10">
        <div class="relative border-b border-slate-100 p-2">
            <x-lucide-search class="pointer-events-none absolute left-5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input x-ref="search" x-model="query" @input="active = 0" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="choose()" type="text" autocomplete="off" placeholder="{{ ui('home.specialties.areaSearch') }}" class="h-10 w-full rounded-lg bg-slate-50 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
        </div>
        <ul x-ref="list" data-lenis-prevent role="listbox" class="thin-scroll max-h-64 overflow-y-auto p-1">
            <template x-for="[city, items] in groups" :key="city">
                <li role="presentation">
                    <p class="px-3 pb-1 pt-2 text-[0.65rem] font-semibold uppercase tracking-[0.14em] text-slate-400" x-text="city"></p>
                    <ul role="presentation">
                        <template x-for="o in items" :key="o.slug">
                            <li role="option" :aria-selected="o.slug === value" :data-active="filtered[active] && filtered[active].slug === o.slug" @click="pick(o.slug)" @mousemove="active = filtered.indexOf(o)" class="flex cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm" :class="[filtered[active] && filtered[active].slug === o.slug ? 'bg-brand-50 text-brand-700' : 'text-slate-700', o.slug === value && 'font-semibold']">
                                <span class="min-w-0 flex-1 truncate" x-text="o.name"></span>
                                <x-lucide-check x-show="o.slug === value" class="h-4 w-4 shrink-0 text-brand-600" />
                                <span x-show="o.slug !== value" class="shrink-0 text-xs tabular-nums text-slate-400" x-text="o.count"></span>
                            </li>
                        </template>
                    </ul>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-3 py-6 text-center text-sm text-slate-500">{{ ui('home.specialties.areaNone') }}</li>
        </ul>
    </div>
</div>
