@php
    $q = fn (string $key, array $replace = []) => __('appointments::messages.queue.'.$key, $replace);
    $strings = [
        'locale' => app()->getLocale() === 'bn' ? 'bn-BD' : 'en',
        'called' => $q('patient_called'),
        'done' => $q('patient_done'),
        'pending' => $q('patient_pending'),
        'cancelled' => $q('patient_cancelled'),
        'upcoming' => $q('patient_upcoming'),
        'next' => $q('patient_next'),
        'ahead' => $q('patient_ahead'),
        'notStarted' => $q('not_started'),
        'offline' => $q('offline'),
        'auto' => $q('auto_update'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <x-favicon />
    <title>{{ $q('patient_title') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 text-slate-900">
    <main
        x-data="queuePatient(@js($patient), @js(route('queue.patient.state', $reference)), @js($strings))"
        x-init="start()"
        class="mx-auto flex min-h-screen max-w-md flex-col px-4 py-6"
    >
        <x-brand />
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-semibold text-slate-900">{{ $doctor }}</p>
            <p class="text-sm text-slate-500">{{ $chamber }}</p>

            <div class="mt-6 grid grid-cols-2 gap-3 text-center">
                <div class="rounded-xl bg-brand-50 px-3 py-4">
                    <p class="text-xs font-medium text-brand-700">{{ $q('your_serial') }}</p>
                    <p class="mt-1 font-display text-5xl font-bold tabular-nums text-brand-700" x-text="data.serial === null ? '-' : number(data.serial)"></p>
                </div>
                <div class="rounded-xl bg-slate-100 px-3 py-4" aria-live="polite">
                    <p class="text-xs font-medium text-slate-600">{{ $q('now_serving') }}</p>
                    <p class="mt-1 font-display text-5xl font-bold tabular-nums text-slate-900" x-text="data.queue.now === null ? '-' : number(data.queue.now)"></p>
                </div>
            </div>

            <p
                class="mt-5 rounded-xl px-4 py-3 text-center text-base font-semibold"
                :class="tone()"
                x-text="message()"
                aria-live="polite"
            ></p>

            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between gap-4" x-show="data.expected_time">
                    <dt class="text-slate-500">{{ $q('expected_time') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="time(data.expected_time)"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">{{ $q('waiting') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="number(data.queue.waiting)"></dd>
                </div>
            </dl>
        </div>
        <p class="mt-4 flex items-center justify-center gap-2 text-xs text-slate-500">
            <span class="h-2 w-2 rounded-full" :class="online ? 'bg-emerald-500' : 'bg-rose-500'"></span>
            <span x-text="online ? strings.auto : strings.offline"></span>
        </p>
    </main>
    <script>
        function queuePatient(initial, url, strings) {
            return {
                data: initial,
                strings,
                online: true,
                number(value) {
                    return String(value).replace(/\d+/g, (digits) => new Intl.NumberFormat(strings.locale, { useGrouping: false }).format(digits));
                },
                time(value) {
                    if (!value) return '';
                    const [h, m] = value.split(':').map(Number);
                    return new Date(2000, 0, 1, h, m).toLocaleTimeString(strings.locale, { hour: 'numeric', minute: '2-digit' });
                },
                message() {
                    if (this.data.status === 'cancelled') return strings.cancelled;
                    if (this.data.status === 'completed') return strings.done;
                    if (!this.data.today) return strings.upcoming.replace(':date', this.data.day);
                    if (this.data.serial === null || this.data.status !== 'confirmed') return strings.pending;
                    if (this.data.called) return strings.called;
                    if (this.data.ahead === 0) return strings.next;
                    return strings.ahead.replace(':count', this.number(this.data.ahead));
                },
                tone() {
                    if (this.data.status === 'confirmed' && this.data.called) return 'bg-amber-100 text-amber-900';
                    if (this.data.status === 'confirmed' && this.data.ahead === 0) return 'bg-brand-600 text-white';
                    return 'bg-slate-100 text-slate-700';
                },
                async poll() {
                    try {
                        const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                        if (!response.ok) throw new Error(String(response.status));
                        this.data = await response.json();
                        this.online = true;
                    } catch (error) {
                        this.online = false;
                    }
                },
                start() {
                    setInterval(() => {
                        if (document.visibilityState === 'visible' && this.data.today) this.poll();
                    }, 20000);
                },
            };
        }
    </script>
</body>
</html>
