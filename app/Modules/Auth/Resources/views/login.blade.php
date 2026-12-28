@php
    $t = fn (string $key): string => __("auth::messages.login_page.{$key}");
    $p = fn (string $key): string => __("auth::messages.patient_login.{$key}");
    $tab = 'flex min-h-13 min-w-0 items-center justify-center gap-2 rounded-lg px-2 text-center text-sm font-semibold leading-tight focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
@endphp

<x-layouts.public>
    <div class="bg-paper">
        <div x-data="{ professional: @js($professional) }" class="mx-auto max-w-[30rem] px-4 py-8 sm:py-14">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div role="group" aria-label="{{ $p('who') }}" class="mb-7 flex gap-1 rounded-xl bg-slate-100 p-1">
                    @foreach ([[false, 'patient', 'user-round'], [true, 'professional', 'stethoscope']] as [$isProfessional, $key, $icon])
                        <a href="{{ locale_route('login', ['as' => $isProfessional ? 'doctor' : 'patient']) }}" role="button" @click.prevent="professional = @js($isProfessional)" @keydown.space.prevent="professional = @js($isProfessional)" aria-pressed="{{ $professional === $isProfessional ? 'true' : 'false' }}" :aria-pressed="professional === @js($isProfessional)" class="{{ $tab }} {{ $isProfessional ? 'flex-[1.6]' : 'flex-1' }}" :class="professional === @js($isProfessional) ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-700 hover:text-slate-900'">
                            <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5 shrink-0" />
                            {{ $p($key) }}
                        </a>
                    @endforeach
                </div>

                <div x-show="! professional" @if ($professional) x-cloak @endif>
                    <h1 class="font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $p('title') }}</h1>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $p('text') }}</p>

                    <form method="POST" action="{{ url('/patient/login') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="mt-6 space-y-5">
                        @csrf
                        <x-form.input size="lg" name="phone" type="tel" :label="$p('phone')" placeholder="01XXXXXXXXX" autocomplete="tel" />
                        <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($p('busy')) : @js($p('submit'))">{{ $p('submit') }}</span></x-ui.button>
                    </form>

                    <p class="mt-6 text-center text-sm text-slate-600">{!! str_replace(':link', '<a href="'.e(locale_route('doctors.index')).'" class="font-medium text-brand-700 hover:underline">'.e($p('browse_link')).'</a>', e($p('browse'))) !!}</p>
                </div>

                <div x-show="professional" @unless ($professional) x-cloak @endunless>
            <h1 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">{{ $t('title') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $t('text') }}</p>

            <form method="POST" action="{{ locale_route('login.store') }}" x-data="{ email: @js(old('email', '')), password: '', ...apiForm({ url: @js(url('/api/v1/auth/login')) }) }" @submit.prevent="submit($event)" class="mt-8 space-y-4">
                @csrf
                @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
                    <p role="alert" class="flex items-center gap-2 rounded-md bg-rose-50 px-3 py-2.5 text-sm text-rose-700"><x-lucide-circle-alert class="h-4 w-4 shrink-0" />{{ $errors->first() }}</p>
                @endif
                <div class="space-y-1.5">
                    <label for="email" class="block text-sm font-medium text-slate-700">{{ $t('login') }}</label>
                    <input id="email" name="email" type="text" inputmode="email" x-model="email" placeholder="{{ $t('login_hint') }}" autocomplete="username" class="h-11 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 {{ $errors->has('email') ? 'border-rose-400' : '' }}">
                    @error('email')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1.5">
                    <label for="password" class="block text-sm font-medium text-slate-700">{{ __('auth::messages.password') }}</label>
                    <x-form.password size="lg" name="password" x-model="password" :placeholder="$t('password_hint')" autocomplete="current-password" :invalid="$errors->has('password')" />
                    @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <p class="text-right"><a href="{{ locale_route('password.forgot') }}" class="text-sm font-medium text-brand-700 hover:underline">{{ $t('forgot') }}</a></p>
                <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($t('busy')) : @js($t('submit'))">{{ $t('submit') }}</span></x-ui.button>
            </form>

            <p class="mt-6 rounded-md bg-brand-50 px-4 py-3 text-sm text-slate-700">
                {{ $t('added') }}
                <a href="{{ locale_route('password.start') }}" class="font-medium text-brand-700 hover:underline">{{ $t('set') }}</a>
            </p>

            <p class="mt-6 text-center text-sm text-slate-600">
                {{ $t('new') }}
                <a href="{{ locale_route('join.choose') }}" class="font-medium text-brand-700 hover:underline">{{ $t('join') }}</a>
            </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
