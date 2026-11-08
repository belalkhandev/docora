@props(['c', 'class' => ''])

<div {{ $attributes->class(['relative overflow-hidden bg-slate-100', $class]) }}>
    <iframe title="{{ $c['name'] }}" src="{{ $c['map'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="absolute inset-0 h-full w-full border-0"></iframe>
    {{ $slot }}
    <a href="{{ $c['directions'] }}" target="_blank" rel="noopener noreferrer" class="absolute bottom-3 right-3 inline-flex h-[2.375rem] items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 text-[0.8125rem] font-bold text-slate-900 shadow-lg hover:border-brand-300 hover:text-brand-700">
        <x-lucide-navigation class="h-4 w-4 text-brand-600" />
        {{ ui('doctorSite.chambers.getDirections') }}
    </a>
</div>
