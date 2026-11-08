@props(['c'])

<ul class="divide-y divide-slate-100">
    @foreach ($c['groups'] as $g)
        <li class="flex justify-between gap-3 py-2 text-sm" :class="{{ \Illuminate\Support\Js::from($g['days']) }}.includes(today) ? 'text-brand-700' : ''">
            <span class="font-semibold" :class="{{ \Illuminate\Support\Js::from($g['days']) }}.includes(today) ? '' : 'text-slate-900'">{{ $g['label'] }}</span>
            <span class="text-right" :class="{{ \Illuminate\Support\Js::from($g['days']) }}.includes(today) ? '' : 'text-slate-700'">{{ $g['hours'] }}</span>
        </li>
    @endforeach
</ul>
