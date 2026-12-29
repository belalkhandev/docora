@props(['icon', 'title'])

<div class="text-center">
    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-100 text-brand-800"><x-dynamic-component :component="'lucide-'.$icon" class="h-7 w-7" /></span>
    <h1 class="mt-5 font-display text-3xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
    <div class="mt-2 text-base leading-7 text-slate-600">{{ $slot }}</div>
</div>
