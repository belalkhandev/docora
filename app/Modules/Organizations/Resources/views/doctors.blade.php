@php($t = fn (string $key, array $replace = []) => __("organizations::messages.public.{$key}", $replace))

<x-layouts.public>
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <a href="{{ $url }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-brand-700"><x-lucide-arrow-left class="h-4 w-4" />{{ $name }}</a>
        <h1 class="mt-6 max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $t('doctors_at', ['name' => $name]) }}</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">{{ $t('doctors_lead', ['name' => $name]) }}</p>

        @if ($doctors->isEmpty())
            <p class="mt-12 border-y border-slate-200 py-14 text-base text-slate-600">{{ $t('no_doctors') }}</p>
        @else
            <div class="mt-10 grid gap-5 lg:grid-cols-2">
                @foreach ($doctors as $doctor)
                    <x-doctor.card :doctor="$doctor" />
                @endforeach
            </div>
            <div class="mt-10">{{ $doctors->links() }}</div>
        @endif
    </div>
</x-layouts.public>
