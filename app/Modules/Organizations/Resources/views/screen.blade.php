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
    <title>{{ $q('display_title', ['chamber' => $name]) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-950 text-white">
    <main
        x-data="waitingRoom(@js($rows), @js(route('organizations.screen.state', ['token' => $token])), @js($strings))"
        x-init="start()"
        class="flex min-h-screen flex-col px-6 py-6 sm:px-10 xl:h-screen xl:py-[3vh]"
    >
        <header class="flex flex-wrap items-center justify-between gap-4">
            <p class="min-w-0 truncate font-display text-2xl font-bold tracking-tight sm:text-3xl">{{ $name }}</p>
            <div class="flex items-center gap-4">
                @include('appointments::queue.partials.sound')
                <p class="font-display text-3xl font-semibold tabular-nums text-slate-200 sm:text-4xl" x-text="clock"></p>
            </div>
        </header>

        <p x-show="rows.length === 0" class="flex flex-1 items-center justify-center text-center text-2xl text-slate-400 sm:text-4xl">{{ $q('no_serials_today') }}</p>

        <section x-show="rows.length > 0" class="grid min-h-0 flex-1 auto-rows-fr gap-5 py-6 sm:grid-cols-2 xl:gap-[2vh] xl:py-[2vh]" :class="columns()">
            <template x-for="row in visible()" :key="row.id">
                <article
                    class="flex min-h-0 min-w-0 flex-col justify-between rounded-3xl p-6 ring-1 xl:px-6 xl:py-[2vh] transition-colors duration-500"
                    :class="flashing.includes(row.id) ? 'bg-amber-300/15 ring-amber-300' : 'bg-white/5 ring-white/10'"
                >
                    <div class="min-w-0">
                        <p class="truncate font-display text-2xl font-bold tracking-tight xl:text-[3vh] xl:leading-normal!" x-text="row.doctor"></p>
                        <p class="mt-1 truncate text-lg text-slate-400 xl:text-[2vh] xl:leading-tight!" x-text="row.chamber"></p>
                    </div>
                    <div class="py-4 text-center xl:py-0" aria-live="polite">
                        <p class="text-base font-semibold text-brand-300 sm:text-lg xl:text-[2.2vh] xl:leading-tight!">{{ $q('now_serving') }}</p>
                        <p
                            class="mt-2 font-display font-bold leading-tight! tabular-nums xl:mt-0"
                            :class="row.now === null ? 'text-3xl text-slate-400 xl:text-[4vh]' : ['text-8xl xl:text-[12vh]', flashing.includes(row.id) ? 'text-amber-300' : 'text-white']"
                            x-text="row.now === null ? strings.notStarted : number(row.now)"
                        ></p>
                    </div>
                    <div class="flex items-end justify-between gap-4 text-lg text-slate-400 xl:text-[2vh] xl:leading-tight!">
                        <p class="min-w-0">
                            <span>{{ $q('next') }}</span>
                            <span class="block truncate font-display text-3xl font-bold tabular-nums text-white xl:text-[3.6vh] xl:leading-tight!" x-text="upcoming(row)"></span>
                        </p>
                        <p class="shrink-0 text-right">
                            <span>{{ $q('waiting') }}</span>
                            <span class="block font-display text-3xl font-bold tabular-nums text-white xl:text-[3.6vh] xl:leading-tight!" x-text="number(row.waiting)"></span>
                        </p>
                    </div>
                </article>
            </template>
        </section>

        <footer class="flex items-center justify-between gap-4 text-sm text-slate-400">
            <p>{{ $q('display_hint') }}</p>
            <p x-show="pages() > 1" class="text-base font-semibold tabular-nums text-slate-300" x-text="number(page + 1) + ' / ' + number(pages())"></p>
            <p class="flex items-center gap-2">
                <span class="h-2 w-2 rounded-full" :class="online ? 'bg-emerald-400' : 'bg-rose-500'"></span>
                <span x-text="online ? strings.updated : strings.offline"></span>
            </p>
        </footer>
    </main>
    @include('appointments::queue.partials.screen-script')
    <script>
        function waitingRoom(initial, url, strings) {
            const PER_PAGE = 6;

            return {
                ...screenBase(strings),
                rows: initial,
                page: 0,
                flashing: [],
                calls: [],
                pages() {
                    return Math.max(1, Math.ceil(this.rows.length / PER_PAGE));
                },
                visible() {
                    return this.rows.slice(this.page * PER_PAGE, (this.page + 1) * PER_PAGE);
                },
                columns() {
                    return this.rows.length > 2 ? 'xl:grid-cols-3' : this.rows.length === 1 ? 'sm:grid-cols-1' : '';
                },
                upcoming(row) {
                    return [...row.next, ...row.next_reports].slice(0, 3).map((serial) => this.number(serial)).join(', ') || '-';
                },
                turn() {
                    this.page = (this.page + 1) % this.pages();
                },
                async poll() {
                    try {
                        const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                        if (!response.ok) throw new Error(String(response.status));
                        const next = await response.json();
                        const before = new Map(this.rows.map((row) => [row.id, row.called_at]));
                        const called = next.filter((row) => row.called_at !== null && row.called_at !== before.get(row.id)).map((row) => ({ id: row.id, serial: row.now }));
                        this.rows = next;
                        this.page = Math.min(this.page, this.pages() - 1);
                        this.online = true;
                        if (called.length > 0) this.announce(called);
                    } catch (error) {
                        this.online = false;
                    }
                },
                {{-- One doctor at a time, so the card that lights up is the one the voice is calling for. --}}
                async announce(called) {
                    this.calls.push(...called);
                    if (this.flashing.length > 0) return;

                    while (this.calls.length > 0) {
                        const call = this.calls.shift();
                        const place = this.rows.findIndex((row) => row.id === call.id);
                        if (place === -1) continue;

                        this.flashing = [call.id];
                        this.page = Math.floor(place / PER_PAGE);
                        await Promise.all([this.say(call.serial), new Promise((done) => setTimeout(done, 4000))]);
                    }
                    this.flashing = [];
                },
                start() {
                    this.tick();
                    setInterval(() => this.tick(), 15000);
                    setInterval(() => this.poll(), 8000);
                    setInterval(() => this.flashing.length === 0 && this.turn(), 12000);
                },
            };
        }
    </script>
</body>
</html>
