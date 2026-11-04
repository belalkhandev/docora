@php
    $control = 'w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
    $err = fn (string $field) => $errors->has($field) ? 'border-rose-400' : '';
@endphp

<x-layouts.auth>
    <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">Create your doctor profile</h1>
    <p class="mt-2 text-sm text-slate-600">It takes two minutes. Your profile goes live after our team verifies your registration.</p>

    <form method="POST" action="{{ locale_route('register.store') }}" class="mt-8 space-y-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="first_name" label="First name" autocomplete="given-name" />
            <x-form.input name="last_name" label="Last name" autocomplete="family-name" />
            <x-form.input name="email" type="email" label="Email" autocomplete="email" />
            <x-form.input name="phone" type="tel" label="Mobile number" placeholder="+880 1XXX XXXXXX" autocomplete="tel" />
            <x-form.select name="specialty" label="Specialty" placeholder="Select specialty" :options="collect($specialties)->pluck('name', 'slug')->all()" />
            <x-form.input name="registration_number" label="BMDC registration no." />
        </div>
        <div class="space-y-1.5">
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $control }} h-10 {{ $err('password') }}">
            @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@else<p class="text-xs text-slate-500">At least 8 characters.</p>@enderror
        </div>
        <x-ui.button type="submit" class="h-11 w-full">Create account</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Already registered?
        <a href="{{ locale_route('login') }}" class="font-medium text-brand-700 hover:underline">Log in</a>
    </p>
</x-layouts.auth>
