<x-layouts.auth width="max-w-[40rem]">
    <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">Docora for organizations</h1>
    <p class="mt-2 text-sm text-slate-600">For hospitals, clinics, diagnostic centres and pharmaceutical companies. Apply here and Docora checks your documents before you can invite doctors.</p>

    <form method="POST" action="{{ locale_route('organizations.apply.store') }}" x-data="{ type: @js(old('type', 'hospital')) }" class="mt-8 space-y-6">
        @csrf
        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-slate-900">Organization</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="type" class="block text-sm font-medium text-slate-700">Type</label>
                    <select id="type" name="type" x-model="type" class="h-11 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 @error('type') border-rose-400 @enderror">
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', 'hospital') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <x-form.input size="lg" name="name" label="Name" placeholder="e.g. Green Life Hospital" />
                <x-form.input size="lg" name="phone" type="tel" label="Phone" placeholder="+880 1XXX XXXXXX" />
                <x-form.input size="lg" name="email" type="email" label="Email (optional)" />
                <x-form.input size="lg" name="trade_license_no" label="Trade licence no." />
                <div x-show="type === 'pharma'" x-cloak>
                    <x-form.input size="lg" name="dgda_license_no" label="DGDA licence no." />
                </div>
            </div>
            <x-form.input size="lg" name="address" label="Address" />
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold text-slate-900">Your login</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input size="lg" name="owner_name" label="Your full name" autocomplete="name" />
                <x-form.input size="lg" name="owner_phone" type="tel" label="Your mobile number" autocomplete="tel" />
                <x-form.input size="lg" name="owner_email" type="email" label="Your email" autocomplete="email" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                    <x-form.password size="lg" name="password" placeholder="At least 8 characters" autocomplete="new-password" :invalid="$errors->has('password')" />
                    @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1.5">
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm password</label>
                    <x-form.password size="lg" name="password_confirmation" placeholder="Re-enter your password" autocomplete="new-password" />
                </div>
            </div>
        </fieldset>

        <x-ui.button type="submit" size="lg" class="w-full">Apply</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Already applied?
        <a href="{{ locale_route('login') }}" class="font-medium text-brand-700 hover:underline">Log in</a>
    </p>
</x-layouts.auth>
