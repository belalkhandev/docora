<x-layouts.public>
    <div class="bg-paper">
        <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="mx-auto max-w-[44.5rem] rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                @if ($sent)
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-700"><x-lucide-check class="h-6 w-6" /></span>
                    <h1 class="mt-4 font-display text-3xl font-bold tracking-tight text-slate-900">{{ __("claims::messages.{$form}.sent_title") }}</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ __("claims::messages.{$form}.sent_text") }}</p>
                @else
                    <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">{{ __("claims::messages.{$form}.title", ['name' => $doctor->localizedName()]) }}</h1>
                    <p class="mt-2 text-sm text-slate-600">{{ __("claims::messages.{$form}.text", ['name' => $doctor->localizedName()]) }}</p>
                    @include("claims::{$form}")
                @endif

                <p class="mt-6 text-sm"><a href="{{ locale_route('doctors.show', ['doctor' => $doctor->slug]) }}" class="font-medium text-brand-700 hover:underline">{{ __('claims::messages.back') }}</a></p>
            </div>
        </div>
    </div>
</x-layouts.public>
