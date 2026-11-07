@props(['tone' => 'dark', 'href' => null, 'compact' => false])

@php($light = $tone === 'light')

<a href="{{ $href ?? locale_route('home') }}" aria-label="{{ config('docora.site.name') }}" class="inline-flex items-center">
    @if ($compact)
        <img src="{{ asset('images/icon.svg') }}" alt="{{ config('docora.site.name') }}" width="100" height="82" class="h-8 w-auto">
    @elseif ($light)
        <img src="{{ asset('images/logo-white.svg') }}" alt="{{ config('docora.site.name') }}" width="300" height="82" class="h-11 w-auto">
    @else
        <img src="{{ asset('images/logo.svg') }}" alt="{{ config('docora.site.name') }}" width="300" height="82" class="brand-logo-dark h-10 w-auto">
        <img src="{{ asset('images/logo-white.svg') }}" alt="" aria-hidden="true" width="300" height="82" class="brand-logo-light hidden h-10 w-auto">
    @endif
</a>
