<x-layouts.public :seo="false">
    <x-slot:head>
        <meta name="robots" content="noindex, nofollow">
        <title inertia>{{ config('docora.site.name') }}</title>
        @viteReactRefresh
        @vite(['src/css/app.css', 'src/app.tsx'])
        @inertiaHead
        <style>
            @media (max-width: 1023px) { .ask-ai-button { bottom: 5.75rem !important; } }
            @media print { body > :not(:has(#app)), body > div > :not(main) { display: none !important; } body > div { min-height: 0 !important; } }
        </style>
    </x-slot:head>
    @inertia
</x-layouts.public>
