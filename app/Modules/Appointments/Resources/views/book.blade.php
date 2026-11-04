@php
    $copy = ui('booking');
    $stepTitle = 'flex items-center gap-3 text-base font-semibold text-slate-900';
    $stepNumber = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white';
    $control = 'w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 aria-invalid:border-rose-400';
    $js = [
        'doctor' => ['slug' => $doctor->slug, 'name' => $doctor->name, 'currency' => $doctor->currency, 'url' => $doctor->url],
        'chambers' => $chambers,
        'initialChamberId' => $initial,
        'apiUrl' => url('/api/v1/appointments'),
        'copy' => [...$copy, 'networkError' => 'Something went wrong. Please try again.'],
    ];
@endphp

<x-layouts.doctor :doctor="$doctor">
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
        <div class="flex items-center gap-4">
            <x-doctor.avatar :src="$doctor->photo_url" :initials="$doctor->initials" :alt="$doctor->name" size="lg" />
            <div class="min-w-0">
                <h1 class="truncate font-display text-3xl font-bold tracking-tight text-slate-900">{{ ui('booking.title', ['name' => $doctor->name]) }}</h1>
                <p class="truncate text-sm text-slate-500">{{ $doctor->specialty->name }} · {{ $doctor->degrees }}</p>
            </div>
        </div>

        @if ($initial === null)
            <p class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">{{ $copy['unavailable'] }}</p>
        @else
            <div x-data="booking(@js($js))">
                <div x-show="confirmed" x-cloak class="mt-8 rounded-xl border border-slate-200 bg-white p-6 text-center sm:p-10">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><x-lucide-circle-check class="h-7 w-7" /></span>
                    <h2 class="mt-5 text-2xl font-semibold tracking-tight text-slate-900" x-text="confirmed?.status === 'confirmed' ? copy.confirmedTitle : copy.requestedTitle"></h2>
                    <p x-show="confirmed?.serial" class="mx-auto mt-4 flex h-20 w-20 items-center justify-center rounded-2xl bg-brand-50 font-display text-4xl font-bold text-brand-700" x-text="confirmed ? number(confirmed.serial) : ''"></p>
                    <p class="mt-3 text-sm text-slate-600" x-text="(confirmed?.status === 'confirmed' ? copy.confirmedText : copy.requestedText).replace('{reference}', confirmed?.reference ?? '')"></p>
                    <dl class="mx-auto mt-8 grid max-w-lg gap-x-8 gap-y-4 rounded-lg bg-slate-50 p-5 text-left sm:grid-cols-2">
                        <div><dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['labels']['doctor'] }}</dt><dd class="mt-0.5 text-sm font-medium text-slate-900" x-text="doctor.name"></dd></div>
                        <div><dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['labels']['chamber'] }}</dt><dd class="mt-0.5 text-sm font-medium text-slate-900" x-text="chamber.name + ', ' + chamber.area"></dd></div>
                        <div><dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['labels']['date'] }}</dt><dd class="mt-0.5 text-sm font-medium text-slate-900" x-text="confirmed ? fmt(confirmed.date, { weekday: 'long', day: 'numeric', month: 'long' }) : ''"></dd></div>
                        <div x-show="confirmed?.serial"><dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['labels']['serial'] }}</dt><dd class="mt-0.5 text-sm font-medium text-slate-900" x-text="confirmed?.serial ? '#' + number(confirmed.serial) + (confirmed.expected_time ? ' · ' + copy.expected.replace('{time}', time(confirmed.expected_time)) : '') : ''"></dd></div>
                        <div><dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['labels']['patient'] }}</dt><dd class="mt-0.5 text-sm font-medium text-slate-900" x-text="confirmed?.patient_name"></dd></div>
                        <div><dt class="text-xs uppercase tracking-wider text-slate-500">{{ $copy['labels']['fee'] }}</dt><dd class="mt-0.5 text-sm font-medium text-slate-900" x-text="money(chamber.fee)"></dd></div>
                    </dl>
                    <div class="mt-8 flex flex-wrap justify-center gap-3">
                        <x-ui.button variant="secondary" :href="$doctor->url">{{ $copy['backToProfile'] }}</x-ui.button>
                        <x-ui.button :href="locale_route('doctors.index')">{{ $copy['findMore'] }}</x-ui.button>
                    </div>
                </div>

                <form x-show="!confirmed" @submit.prevent="submit()" novalidate class="mt-8 space-y-6">
                    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">1</span>{{ $copy['step1'] }}</h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <template x-for="item in chambers" :key="item.id">
                                <button type="button" @click="pickChamber(item)" :aria-pressed="item.id === chamberId" class="rounded-lg border p-4 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" :class="item.id === chamberId ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:border-brand-300'">
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="text-sm font-semibold text-slate-900" x-text="item.name"></span>
                                        <span class="text-sm font-semibold text-brand-700" x-text="money(item.fee)"></span>
                                    </span>
                                    <span class="mt-1.5 flex items-start gap-1.5 text-xs text-slate-500"><x-lucide-map-pin class="mt-0.5 h-3.5 w-3.5 shrink-0" /><span x-text="item.address"></span></span>
                                </button>
                            </template>
                        </div>
                    </section>

                    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">2</span>{{ $copy['step2'] }}</h2>
                        <p x-show="allFull" class="mt-4 rounded-md bg-slate-50 p-4 text-sm text-slate-600">{{ $copy['fullAll'] }}</p>
                        <div x-show="!allFull" class="mt-4 flex flex-wrap gap-2">
                            <template x-for="entry in chamber.dates" :key="entry.date">
                                <button type="button" :disabled="entry.full" @click="date = entry.date" :aria-pressed="entry.date === date" class="w-16 shrink-0 rounded-lg border px-2 py-2.5 text-center transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600" :class="[entry.date === date ? 'border-brand-600 bg-brand-50 ring-1 ring-brand-600' : 'border-slate-200 bg-white hover:border-brand-300', entry.full ? 'cursor-not-allowed bg-slate-50 opacity-60 hover:border-slate-200' : '']">
                                    <span class="block text-xs text-slate-500" x-text="fmt(entry.date, { weekday: 'short' })"></span>
                                    <span class="block text-lg font-semibold text-slate-900" x-text="fmt(entry.date, { day: 'numeric' })"></span>
                                    <span class="block text-xs text-slate-500" x-text="entry.full ? copy.full : fmt(entry.date, { month: 'short' })"></span>
                                </button>
                            </template>
                        </div>
                        <p x-show="errors.date" class="mt-2 text-xs text-rose-600" x-text="errors.date"></p>
                        <p class="mt-3 flex items-start gap-2 rounded-md bg-brand-50 px-3 py-2.5 text-xs text-brand-800"><x-lucide-message-square-text class="mt-0.5 h-3.5 w-3.5 shrink-0" />{{ $copy['smsNote'] }}</p>
                    </section>

                    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 class="{{ $stepTitle }}"><span class="{{ $stepNumber }}">3</span>{{ $copy['step3'] }}</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-1.5">
                                <label for="patient-name" class="block text-sm font-medium text-slate-700">{{ $copy['patientName'] }}</label>
                                <input id="patient-name" x-model="values.patient_name" autocomplete="name" :aria-invalid="!!errors.patient_name" class="{{ $control }} h-10">
                                <p x-show="errors.patient_name" class="text-xs text-rose-600" x-text="errors.patient_name"></p>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="patient-phone" class="block text-sm font-medium text-slate-700">{{ $copy['mobile'] }}</label>
                                <input id="patient-phone" type="tel" placeholder="+880 1XXX XXXXXX" x-model="values.patient_phone" autocomplete="tel" :aria-invalid="!!errors.patient_phone" class="{{ $control }} h-10">
                                <p x-show="errors.patient_phone" class="text-xs text-rose-600" x-text="errors.patient_phone"></p>
                            </div>

                            <div class="flex flex-col gap-1.5 sm:col-span-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-medium text-slate-700">{{ $copy['age'] }}</span>
                                    <div class="flex overflow-hidden rounded-md border border-slate-200" role="group" aria-label="{{ $copy['age'] }}">
                                        <button type="button" @click="switchMode('age')" :aria-pressed="ageMode === 'age'" class="flex-1 whitespace-nowrap px-3 py-1.5 text-xs font-medium transition-colors" :class="ageMode === 'age' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'">{{ $copy['ageByAge'] }}</button>
                                        <button type="button" @click="switchMode('dob')" :aria-pressed="ageMode === 'dob'" class="flex-1 whitespace-nowrap border-l border-slate-200 px-3 py-1.5 text-xs font-medium transition-colors" :class="ageMode === 'dob' ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'">{{ $copy['ageByDob'] }}</button>
                                    </div>
                                </div>

                                <div x-show="ageMode === 'age'" class="flex flex-col gap-2">
                                    <div class="grid grid-cols-3 gap-3">
                                        @foreach ([['years', $copy['years'], 120], ['months', $copy['months'], 11], ['days', $copy['days'], 30]] as [$key, $label, $max])
                                            <div class="relative">
                                                <input type="number" min="0" max="{{ $max }}" inputmode="numeric" aria-label="{{ $label }}" x-model="values.{{ $key }}" class="{{ $control }} h-10 pr-16">
                                                <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">{{ $label }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <p x-show="approxDob" class="text-xs text-slate-500">{{ $copy['bornAround'] }} <span x-text="approxDob"></span></p>
                                </div>

                                <div x-show="ageMode === 'dob'" class="flex flex-col gap-2">
                                    <div class="grid grid-cols-[0.8fr_1.4fr_1fr] gap-3">
                                        <select aria-label="{{ $copy['day'] }}" x-model.number="dobParts.day" @change="updateDob()" :aria-invalid="dobInFuture" class="{{ $control }} h-10 pr-8"><option value="0">{{ $copy['day'] }}</option><template x-for="n in maxDay" :key="n"><option :value="n" x-text="n"></option></template></select>
                                        <select aria-label="{{ $copy['month'] }}" x-model.number="dobParts.month" @change="updateDob()" :aria-invalid="dobInFuture" class="{{ $control }} h-10 pr-8"><option value="0">{{ $copy['month'] }}</option><template x-for="(name, index) in months()" :key="index"><option :value="index + 1" x-text="name"></option></template></select>
                                        <select aria-label="{{ $copy['year'] }}" x-model.number="dobParts.year" @change="updateDob()" :aria-invalid="dobInFuture" class="{{ $control }} h-10 pr-8"><option value="0">{{ $copy['year'] }}</option><template x-for="n in 121" :key="n"><option :value="thisYear - n + 1" x-text="thisYear - n + 1"></option></template></select>
                                    </div>
                                    <p x-show="derivedAge" class="inline-flex rounded-md bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-700" x-text="derivedAge ? describeAge(derivedAge) : ''"></p>
                                </div>

                                <p x-show="dobInFuture" class="text-xs text-rose-600">{{ $copy['dobFuture'] }}</p>
                                <p x-show="errors.patient_age || errors.patient_dob" class="text-xs text-rose-600" x-text="errors.patient_age || errors.patient_dob"></p>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <label for="patient-gender" class="block text-sm font-medium text-slate-700">{{ $copy['gender'] }}</label>
                                <select id="patient-gender" x-model="values.patient_gender" class="{{ $control }} h-10 pr-8">
                                    @foreach ($copy['genders'] as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="patient-blood" class="block text-sm font-medium text-slate-700">{{ $copy['bloodGroup'] }}</label>
                                <select id="patient-blood" x-model="values.blood_group" class="{{ $control }} h-10 pr-8">
                                    <option value="">{{ $copy['notSure'] }}</option>
                                    @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group)
                                        <option value="{{ $group }}">{{ $group }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="patient-weight" class="block text-sm font-medium text-slate-700">{{ $copy['weight'] }}</label>
                                <input id="patient-weight" type="number" min="0" step="0.1" inputmode="decimal" x-model="values.weight" class="{{ $control }} h-10">
                                <p x-show="errors.patient_weight" class="text-xs text-rose-600" x-text="errors.patient_weight"></p>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="patient-height" class="block text-sm font-medium text-slate-700">{{ $copy['height'] }}</label>
                                <input id="patient-height" type="number" min="0" step="0.1" inputmode="decimal" x-model="values.height" class="{{ $control }} h-10">
                                <p x-show="errors.patient_height" class="text-xs text-rose-600" x-text="errors.patient_height"></p>
                            </div>
                            <div class="space-y-1.5 sm:col-span-2">
                                <label for="patient-reason" class="block text-sm font-medium text-slate-700">{{ $copy['reason'] }}</label>
                                <textarea id="patient-reason" rows="3" x-model="values.reason" class="{{ $control }} py-2 leading-6"></textarea>
                            </div>
                        </div>
                    </section>

                    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold text-slate-900" x-text="date ? fmt(date, { weekday: 'long', day: 'numeric', month: 'long' }) : copy.selectSlot"></p>
                            <p class="mt-0.5 text-slate-500"><span x-text="chamber.name"></span> · <span x-text="money(chamber.fee)"></span> {{ $copy['payable'] }}</p>
                            <p x-show="message" role="alert" class="mt-2 flex items-center gap-1.5 text-rose-600"><x-lucide-circle-alert class="h-4 w-4 shrink-0" /><span x-text="message"></span></p>
                        </div>
                        <button type="submit" :disabled="!date || submitting" class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-md bg-brand-600 px-6 text-sm font-medium text-white transition-colors hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-60">
                            <x-lucide-loader-circle x-show="submitting" class="h-4 w-4 animate-spin" />
                            {{ $copy['confirm'] }}
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-layouts.doctor>
