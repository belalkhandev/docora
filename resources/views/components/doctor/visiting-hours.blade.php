@props(['visits', 'compact' => false, 'limit' => 3])

@php
    $order = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
    $groups = [];
    foreach ($visits as $visit) {
        $groups[$visit['opens_at'].'-'.$visit['closes_at']][] = $visit['day'];
    }
    $dayLabel = function (array $days) use ($order): string {
        $indexes = array_map(fn ($day) => array_search($day, $order, true), $days);
        $consecutive = true;
        foreach ($indexes as $i => $value) {
            if ($i > 0 && $value !== $indexes[$i - 1] + 1) {
                $consecutive = false;
            }
        }

        return count($days) > 2 && $consecutive
            ? ui('weekdays.'.$days[0]).' – '.ui('weekdays.'.$days[count($days) - 1])
            : implode(', ', array_map(fn ($day) => ui('weekdays.'.$day), $days));
    };
@endphp

@if ($visits)
    @if ($compact)
        @php
            $keys = array_keys($groups);
            [$from, $to] = explode('-', $keys[0]);
            $rest = count($keys) - 1;
        @endphp
        <p class="flex items-start gap-1.5 text-xs text-slate-600">
            <x-lucide-clock class="mt-px h-3.5 w-3.5 shrink-0 text-brand-600" />
            <span class="line-clamp-2">
                <span class="font-medium text-slate-800">{{ $dayLabel($groups[$keys[0]]) }}</span> · {{ ui_time($from) }} - {{ ui_time($to) }}
                @if ($rest > 0)<span class="text-slate-400"> +{{ ui_number($rest) }}</span>@endif
            </span>
        </p>
    @else
        @php
            $shown = array_slice($visits, 0, $limit);
            $hidden = count($visits) - count($shown);
        @endphp
        <ul class="space-y-1 text-sm text-slate-600">
            @foreach ($shown as $visit)
                <li class="flex items-center gap-2">
                    <x-lucide-clock class="h-3.5 w-3.5 shrink-0 text-brand-600" />
                    <span class="w-9 font-medium text-slate-800">{{ ui('weekdays.'.$visit['day']) }}</span>
                    <span>{{ ui_time($visit['opens_at']) }} - {{ ui_time($visit['closes_at']) }}</span>
                </li>
            @endforeach
            @if ($hidden > 0)
                <li class="pl-5 text-xs text-slate-500">{{ ui('common.moreDays', ['count' => ui_number($hidden)]) }}</li>
            @endif
        </ul>
    @endif
@endif
