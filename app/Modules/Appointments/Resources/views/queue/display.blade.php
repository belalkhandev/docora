@php
    $q = fn (string $key, array $replace = []) => __('appointments::messages.queue.'.$key, $replace);
    $strings = [
        'locale' => app()->getLocale() === 'bn' ? 'bn-BD' : 'en',
        'notStarted' => $q('not_started'),
        'updated' => $q('updated'),
        'offline' => $q('offline'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <x-favicon />
    <title>{{ $q('display_title', ['chamber' => $chamber]) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-950 text-white">
    <main
        x-data="queueDisplay(@js($state), @js(route('queue.state', ['token' => $token])), @js($strings))"
        x-init="start()"
        class="flex min-h-screen flex-col px-6 py-6 sm:px-10 sm:py-8"
    >
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="truncate font-display text-2xl font-bold tracking-tight sm:text-3xl">{{ $doctor }}</p>
                <p class="mt-1 truncate text-base text-slate-400 sm:text-lg">{{ $chamber }}</p>
            </div>
            <div class="flex items-center gap-4">
                <button
                    type="button"
                    x-show="!sound"
                    @click="enableSound()"
                    class="rounded-full border border-white/20 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                >{{ $q('sound_on') }}</button>
                <p class="font-display text-3xl font-semibold tabular-nums text-slate-200 sm:text-4xl" x-text="clock"></p>
            </div>
        </header>

        <section class="grid flex-1 items-center gap-10 py-8 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
            <div class="text-center" aria-live="polite">
                <p class="text-lg font-semibold uppercase tracking-[0.2em] text-brand-300 sm:text-2xl">{{ $q('now_serving') }}</p>
                <p
                    class="mt-4 font-display font-bold leading-none tracking-tight tabular-nums transition-transform duration-500"
                    :class="[flash ? 'scale-110 text-amber-300' : 'text-white', state.now === null ? 'text-[9vw] text-slate-500' : 'text-[34vw] lg:text-[24vw]']"
                    x-text="state.now === null ? strings.notStarted : number(state.now)"
                ></p>
            </div>
            <div class="rounded-3xl bg-white/5 p-6 ring-1 ring-white/10 sm:p-8">
                <p class="text-base font-semibold uppercase tracking-[0.18em] text-slate-400 sm:text-lg">{{ $q('next') }}</p>
                <ol class="mt-5 grid grid-cols-3 gap-3 lg:grid-cols-1">
                    <template x-for="serial in state.next" :key="serial">
                        <li class="rounded-2xl bg-white/10 py-4 text-center font-display text-5xl font-bold tabular-nums sm:text-6xl" x-text="number(serial)"></li>
                    </template>
                </ol>
                <div x-show="state.next_reports.length > 0" class="mt-8">
                    <p class="text-base font-semibold uppercase tracking-[0.18em] text-slate-400 sm:text-lg">{{ $q('next_reports') }}</p>
                    <ol class="mt-4 grid grid-cols-3 gap-3">
                        <template x-for="serial in state.next_reports" :key="serial">
                            <li class="rounded-2xl bg-white/10 py-3 text-center font-display text-3xl font-bold tabular-nums sm:text-4xl" x-text="number(serial)"></li>
                        </template>
                    </ol>
                </div>
                <p x-show="state.next.length === 0 && state.next_reports.length === 0" class="mt-5 text-lg text-slate-400">{{ $q('no_one_waiting') }}</p>
                <p class="mt-6 text-lg text-slate-300">
                    <span>{{ $q('waiting') }}</span>
                    <span class="font-semibold tabular-nums text-white" x-text="number(state.waiting)"></span>
                </p>
            </div>
        </section>

        <footer class="flex items-center justify-between gap-4 text-sm text-slate-500">
            <p>{{ $q('display_hint') }}</p>
            <p class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full" :class="online ? 'bg-emerald-400' : 'bg-rose-500'"></span>
                <span x-text="online ? strings.updated : strings.offline"></span>
            </p>
        </footer>
    </main>
    <script>
        function queueDisplay(initial, url, strings) {
            return {
                state: initial,
                strings,
                online: true,
                flash: false,
                sound: false,
                clock: '',
                audio: null,
                number(value) {
                    return String(value).replace(/\d+/g, (digits) => new Intl.NumberFormat(strings.locale, { useGrouping: false }).format(digits));
                },
                tick() {
                    this.clock = new Date().toLocaleTimeString(strings.locale, { hour: 'numeric', minute: '2-digit' });
                },
                enableSound() {
                    this.audio = new (window.AudioContext || window.webkitAudioContext)();
                    this.sound = true;
                    this.chime();
                },
                chime() {
                    if (!this.audio) return;
                    [0, 0.35].forEach((offset, index) => {
                        const osc = this.audio.createOscillator();
                        const gain = this.audio.createGain();
                        const at = this.audio.currentTime + offset;
                        osc.frequency.value = index === 0 ? 880 : 660;
                        gain.gain.setValueAtTime(0.0001, at);
                        gain.gain.exponentialRampToValueAtTime(0.4, at + 0.03);
                        gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.6);
                        osc.connect(gain).connect(this.audio.destination);
                        osc.start(at);
                        osc.stop(at + 0.65);
                    });
                },
                async poll() {
                    try {
                        const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                        if (!response.ok) throw new Error(String(response.status));
                        const next = await response.json();
                        const changed = next.now !== this.state.now || next.called_at !== this.state.called_at;
                        this.state = next;
                        this.online = true;
                        if (changed && next.now !== null) {
                            this.flash = true;
                            this.chime();
                            setTimeout(() => (this.flash = false), 2500);
                        }
                    } catch (error) {
                        this.online = false;
                    }
                },
                start() {
                    this.tick();
                    setInterval(() => this.tick(), 15000);
                    setInterval(() => this.poll(), 8000);
                },
            };
        }
    </script>
</body>
</html>
