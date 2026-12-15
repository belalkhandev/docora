<x-layouts.public :seo="false">
    <x-slot:head>
        <meta name="robots" content="noindex, nofollow">
        <title inertia>{{ config('docora.site.name') }}</title>
        @viteReactRefresh
        @vite(['src/css/app.css', 'src/app.tsx'])
        @inertiaHead
    </x-slot:head>
    @inertia
</x-layouts.public>
