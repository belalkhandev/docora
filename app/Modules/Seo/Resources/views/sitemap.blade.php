{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($groups as $group)
    <url>
        <loc>{{ $group['loc'] }}</loc>
@if ($group['lastmod'])
        <lastmod>{{ $group['lastmod'] }}</lastmod>
@endif
        <priority>{{ $group['priority'] }}</priority>
    </url>
@endforeach
</urlset>
