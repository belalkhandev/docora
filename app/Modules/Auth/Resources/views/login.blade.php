<x-layouts.auth>
    <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">Welcome back, doctor</h1>
    <p class="mt-2 text-sm text-slate-600">Log in to manage your profile, chambers and appointments.</p>

    <form method="POST" action="{{ locale_route('login.store') }}" x-data="{ email: @js(old('email', '')), password: '', ...apiForm({ url: @js(url('/api/v1/auth/login')) }) }" @submit.prevent="submit($event)" class="mt-8 space-y-4">
        @csrf
        @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
            <p role="alert" class="flex items-center gap-2 rounded-md bg-rose-50 px-3 py-2.5 text-sm text-rose-700"><x-lucide-circle-alert class="h-4 w-4 shrink-0" />{{ $errors->first() }}</p>
        @endif
        <div class="space-y-1.5">
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" x-model="email" autocomplete="email" class="h-10 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 {{ $errors->has('email') ? 'border-rose-400' : '' }}">
            @error('email')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="space-y-1.5">
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" x-model="password" autocomplete="current-password" class="h-10 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 {{ $errors->has('password') ? 'border-rose-400' : '' }}">
            @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <x-ui.button type="submit" class="h-11 w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? 'Logging in…' : 'Log in'">Log in</span></x-ui.button>
        @if (app()->environment('local'))
            <x-ui.button variant="secondary" class="h-11 w-full" @click="email = 'doctor@docora.test'; password = 'password'">Fill demo doctor account</x-ui.button>
        @endif
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        New here?
        <a href="{{ locale_route('register') }}" class="font-medium text-brand-700 hover:underline">Create your doctor profile</a>
    </p>
</x-layouts.auth>
