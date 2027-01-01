@props(['src', 'sizes'])

@php($srcset = \App\Support\WebpImage::srcset($src))
<img {{ $attributes->merge(['decoding' => 'async', 'referrerpolicy' => 'no-referrer']) }} @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif src="{{ $src }}">
