@php
    $t = fn (string $key): string => __("prescriptions::messages.verify.{$key}");
    $facts = array_filter([
        $t('ref') => $ref,
        $t('number') => $number,
        $t('date') => ui_date($date->toDateString()),
        $t('chamber') => $chamber,
    ]);
    [$box, $tone, $icon] = [
        'valid' => ['border-emerald-200 bg-emerald-50', 'text-emerald-600', 'badge-check'],
        'cancelled' => ['border-rose-200 bg-rose-50', 'text-rose-600', 'circle-x'],
        'draft' => ['border-amber-200 bg-amber-50', 'text-amber-600', 'clock'],
    ][$state];
@endphp

<x-layouts.public>
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6 sm:py-14">
        <div class="flex items-start gap-4 rounded-xl border p-5 {{ $box }}">
            <x-dynamic-component :component="'lucide-'.$icon" class="h-8 w-8 shrink-0 {{ $tone }}" />
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900">{{ $t($state) }}</h1>
                <p class="mt-1 text-sm text-slate-700">{{ $t($state.'_hint') }}</p>
            </div>
        </div>

        @if ($doctor !== null)
        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-bold text-slate-900">{{ $doctor->fullName() }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $doctor->degrees }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $t('bmdc') }}: {{ $doctor->registration_number }}</p>
            <dl class="mt-5 grid gap-4 border-t border-slate-200 pt-5 text-sm sm:grid-cols-2">
                @foreach ($facts as $label => $value)
                    <div>
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
        @endif

        @if ($medicines !== [])
            <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-lg font-bold text-slate-900">{{ $t('medicines') }}</h2>
                <ol class="mt-3 divide-y divide-slate-100">
                    @foreach ($medicines as $medicine)
                        <li class="py-3 text-sm">
                            <p class="font-semibold text-slate-900">{{ $loop->iteration }}. {{ $medicine['name'] }}</p>
                            @if ($medicine['generic'] !== '')
                                <p class="text-slate-500">{{ $medicine['generic'] }}</p>
                            @endif
                            @if ($medicine['schedule'] !== '')
                                <p class="mt-0.5 text-slate-700">{{ $medicine['schedule'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <p class="mt-6 text-sm text-slate-500">{{ $t('privacy') }}</p>
    </div>
</x-layouts.public>
