@php
    $t = fn (string $key): string => __("auth::messages.login_page.{$key}");
    $p = fn (string $key): string => __("auth::messages.patient_login.{$key}");
@endphp

<x-layouts.auth>
    <div x-data="{ professional: @js($professional) }">
        <div x-show="! professional" @if ($professional) x-cloak @endif>
            <x-auth.heading icon="heart-pulse" :title="$p('title')">{{ $p('text') }}</x-auth.heading>

            <form method="POST" action="{{ url('/patient/login') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="mt-8 space-y-6">
                @csrf
                <x-form.input size="xl" icon="smartphone" name="phone" type="tel" :label="$p('phone')" placeholder="01XXXXXXXXX" autocomplete="tel" />
                <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($p('busy')) : @js($p('submit'))">{{ $p('submit') }}</span></x-ui.button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">{!! str_replace(':link', '<a href="'.e(locale_route('doctors.index')).'" class="font-semibold text-brand-700 hover:underline">'.e($p('browse_link')).'</a>', e($p('browse'))) !!}</p>

            <div class="mt-8 border-t border-slate-200 pt-8">
                <x-ui.button variant="secondary" size="lg" :href="locale_route('login', ['as' => 'doctor'])" @click.prevent="professional = true" class="w-full"><x-lucide-stethoscope class="h-5 w-5 text-brand-700" />{{ $p('as_professional') }}</x-ui.button>
            </div>
        </div>

        <div x-show="professional" @unless ($professional) x-cloak @endunless>
            <x-auth.heading icon="stethoscope" :title="$t('title')">{{ $t('text') }}</x-auth.heading>

            <form method="POST" action="{{ locale_route('login.store') }}" x-data="{ email: @js(old('email', '')), password: '', ...apiForm({ url: @js(url('/api/v1/auth/login')) }) }" @submit.prevent="submit($event)" class="mt-8 space-y-6">
                @csrf
                @if ($errors->any() && ! $errors->hasAny(['email', 'password', 'phone']))
                    <p role="alert" class="flex items-center gap-2 rounded-md bg-rose-50 px-3 py-2.5 text-sm text-rose-700"><x-lucide-circle-alert class="h-4 w-4 shrink-0" />{{ $errors->first() }}</p>
                @endif
                <x-form.input size="xl" icon="user-round" name="email" inputmode="email" x-model="email" :label="$t('login')" :placeholder="$t('login_hint')" autocomplete="username" />
                <div class="space-y-1.5">
                    <label for="password" class="block text-sm font-medium text-slate-700">{{ __('auth::messages.password') }}</label>
                    <x-form.password size="xl" icon="lock-keyhole" name="password" x-model="password" :placeholder="$t('password_hint')" autocomplete="current-password" :invalid="$errors->has('password')" />
                    @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    <p class="pt-1 text-right"><a href="{{ locale_route('password.forgot') }}" class="text-sm font-medium text-brand-700 hover:underline">{{ $t('forgot') }}</a></p>
                </div>
                <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($t('busy')) : @js($t('submit'))">{{ $t('submit') }}</span></x-ui.button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                {{ $t('new') }}
                <a href="{{ locale_route('register') }}" class="font-semibold text-brand-700 hover:underline">{{ $t('join') }}</a>
            </p>

            <div class="mt-8 border-t border-slate-200 pt-8">
                <x-ui.button variant="secondary" size="lg" :href="locale_route('login', ['as' => 'patient'])" @click.prevent="professional = false" class="w-full"><x-lucide-user-round class="h-5 w-5 text-brand-700" />{{ $p('as_patient') }}</x-ui.button>
            </div>
        </div>
    </div>
</x-layouts.auth>
