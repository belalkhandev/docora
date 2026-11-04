{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($groups as $group)
@foreach ($group['variants'] as $locale => $loc)
    <url>
        <loc>{{ $loc }}</loc>
@if ($group['lastmod'])
        <lastmod>{{ $group['lastmod'] }}</lastmod>
@endif
        <priority>{{ $group['priority'] }}</priority>
@foreach ($group['variants'] as $alternateLocale => $alternate)
        <xhtml:link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternate }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $group['default'] }}"/>
    </url>
@endforeach
@endforeach
</urlset>
