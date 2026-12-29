@php($a = fn (string $key) => __("organizations::messages.apply.{$key}"))

<x-layouts.public>
    <div class="bg-paper">
        <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="mx-auto max-w-[44.5rem] rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">{{ $a('title') }}</h1>
                <p class="mt-2 text-sm text-slate-600">{{ $a('lead') }}</p>

                <form method="POST" action="{{ locale_route('organizations.apply.store') }}" x-data="{ type: @js(old('type', $selected)) }" class="mt-8 space-y-6">
                    @csrf
                    <fieldset class="space-y-4">
                        <legend class="text-sm font-semibold text-slate-900">{{ $a('organization') }}</legend>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="type" class="block text-sm font-medium text-slate-700">{{ $a('type') }}</label>
                                <select id="type" name="type" x-model="type" class="h-11 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 @error('type') border-rose-400 @enderror">
                                    @foreach ($types as $value => $label)
                                        <option value="{{ $value }}" @selected(old('type', $selected) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('type')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <x-form.input size="lg" name="name" :label="$a('name')" :placeholder="$a('name_hint')" />
                            <x-form.input size="lg" name="phone" type="tel" :label="$a('phone')" placeholder="+880 1XXX XXXXXX" />
                            <x-form.input size="lg" name="email" type="email" :label="$a('email')" />
                            <x-form.input size="lg" name="trade_license_no" :label="$a('trade')" />
                            <div x-show="['pharma', 'pharmacy'].includes(type)" x-cloak>
                                <x-form.input size="lg" name="dgda_license_no" :label="$a('dgda')" />
                            </div>
                        </div>
                        <x-form.input size="lg" name="address" :label="$a('address')" />
                    </fieldset>

                    <fieldset class="space-y-4">
                        <legend class="text-sm font-semibold text-slate-900">{{ $a('login') }}</legend>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-form.input size="lg" name="owner_name" :label="$a('owner_name')" autocomplete="name" />
                            <x-form.input size="lg" name="owner_phone" type="tel" :label="$a('owner_phone')" autocomplete="tel" />
                            <x-form.input size="lg" name="owner_email" type="email" :label="$a('owner_email')" autocomplete="email" />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="password" class="block text-sm font-medium text-slate-700">{{ $a('password') }}</label>
                                <x-form.password size="lg" name="password" :placeholder="$a('password_hint')" autocomplete="new-password" :invalid="$errors->has('password')" />
                                @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="space-y-1.5">
                                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">{{ $a('confirm') }}</label>
                                <x-form.password size="lg" name="password_confirmation" :placeholder="$a('confirm_hint')" autocomplete="new-password" />
                            </div>
                        </div>
                    </fieldset>

                    <x-ui.button type="submit" size="lg" class="w-full">{{ $a('submit') }}</x-ui.button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600">
                    {{ $a('already') }}
                    <a href="{{ locale_route('login', ['as' => 'doctor']) }}" class="font-medium text-brand-700 hover:underline">{{ $a('login_link') }}</a>
                </p>
            </div>
        </div>
    </div>
</x-layouts.public>
