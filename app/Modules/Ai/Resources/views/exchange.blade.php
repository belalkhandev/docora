@php
    $copy = ui('ai');
    $emergency = $suggestion->urgency === 'emergency';
    $tones = ['routine' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'soon' => 'bg-amber-50 text-amber-700 ring-amber-200', 'emergency' => 'bg-rose-50 text-rose-700 ring-rose-200'];
@endphp

<article class="space-y-3">
    <p class="ml-auto w-fit max-w-[85%] rounded-xl rounded-br-sm bg-brand-600 px-4 py-2.5 text-sm text-white">{{ $question }}</p>
    <div class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-lucide-bot class="h-5 w-5" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['suggested'] }}</p>
                <p class="text-lg font-semibold text-slate-900">{{ $suggestion->specialty->name }}</p>
            </div>
            <span class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $tones[$suggestion->urgency] }}">{{ $copy['urgency'][$suggestion->urgency] }}</span>
        </div>
        <p class="mt-4 text-sm leading-6 text-slate-700">{{ $suggestion->summary }}</p>
        <ul class="mt-4 space-y-2 rounded-lg p-4 text-sm {{ $emergency ? 'bg-rose-50 text-rose-800' : 'bg-slate-50 text-slate-700' }}">
            @foreach ($suggestion->advice as $item)
                <li class="flex items-start gap-2.5">
                    @if ($emergency)
                        <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
                    @else
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span>
                    @endif
                    {{ $item }}
                </li>
            @endforeach
        </ul>

        @if ($suggestion->doctors)
            <div class="mt-6 flex items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-slate-900">{{ ui('ai.doctorsTitle', ['specialty' => $suggestion->specialty->name]) }}</h3>
                <x-ui.button variant="ghost" size="sm" :href="locale_route('specialties.show', ['specialty' => $suggestion->specialty->slug])">{{ $copy['viewAll'] }}<x-lucide-arrow-right class="h-3.5 w-3.5" /></x-ui.button>
            </div>
            <div class="mt-3 grid gap-4 md:grid-cols-2">
                @foreach (array_slice($suggestion->doctors, 0, 2) as $doctor)
                    <x-doctor.card :doctor="$doctor" />
                @endforeach
            </div>
        @endif
    </div>
</article>
