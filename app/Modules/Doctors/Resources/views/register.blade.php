@php
    $control = 'w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
    $err = fn (string $field) => $errors->has($field) ? 'border-rose-400' : '';
    $titles = array_combine(App\Modules\Doctors\Data\RegisterDoctorData::TITLES, App\Modules\Doctors\Data\RegisterDoctorData::TITLES);
    $genders = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];
@endphp

<x-layouts.public>
    <div class="bg-paper">
        <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="mx-auto max-w-[44.5rem] rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">Create your doctor account</h1>
                <p class="mt-2 text-sm text-slate-600">Start with a few details. We will verify your email and phone, and you can complete the rest of your profile afterwards.</p>

                <form method="POST" action="{{ locale_route('register.store') }}" enctype="multipart/form-data" x-data="apiForm({ url: @js(url('/api/v1/doctor/register')) })" @submit.prevent="submit($event)" class="mt-8 space-y-4">
                    @csrf
                    <fieldset class="space-y-1.5">
                        <legend class="block text-sm font-medium text-slate-700">Full name</legend>
                        <div class="grid grid-cols-[8.5rem_1fr] gap-2">
                            <x-form.dropdown size="lg" name="title" :options="$titles" value="Dr." placeholder="Title" :invalid="$errors->has('title')" />
                            <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" placeholder="e.g. Nadia Rahman Karim" autocomplete="name" aria-label="Full name" class="{{ $control }} h-11 {{ $err('full_name') }}">
                        </div>
                        @error('title')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        @error('full_name')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input size="lg" name="email" type="email" label="Email" placeholder="you@example.com" autocomplete="email" />
                        <x-form.input size="lg" name="phone" type="tel" label="Mobile number" placeholder="+880 1XXX XXXXXX" autocomplete="tel" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <fieldset class="space-y-1.5">
                            <legend class="block text-sm font-medium text-slate-700">Gender</legend>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($genders as $value => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="gender" value="{{ $value }}" class="peer sr-only" @checked(old('gender') === $value)>
                                        <span class="flex h-11 items-center justify-center rounded-md border border-slate-200 bg-white text-sm font-medium text-slate-600 transition-colors hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/30 {{ $errors->has('gender') ? 'border-rose-400' : '' }}">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('gender')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        </fieldset>

                        <fieldset class="space-y-1.5">
                            <legend class="block text-sm font-medium text-slate-700">Doctor type</legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (App\Modules\Doctors\Enums\DoctorType::cases() as $type)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="doctor_type" value="{{ $type->value }}" required class="peer sr-only" @checked(old('doctor_type', 'medical') === $type->value)>
                                        <span class="flex h-11 items-center justify-center rounded-md border border-slate-200 bg-white text-sm font-medium text-slate-600 transition-colors hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/30 {{ $err('doctor_type') }}">{{ $type->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('doctor_type')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        </fieldset>
                    </div>

                    <x-form.input size="lg" name="registration_number" label="BMDC registration no." placeholder="e.g. A-12345" />

                    <div class="space-y-1.5">
                        <label for="bmdc_certificate" class="block text-sm font-medium text-slate-700">BMDC certificate (optional)</label>
                        <input id="bmdc_certificate" name="bmdc_certificate" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" aria-describedby="bmdc_certificate_hint" class="{{ $control }} h-11 py-[0.3125rem] file:mr-3 file:h-8 file:cursor-pointer file:rounded file:border-0 file:bg-brand-50 file:px-3 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 {{ $err('bmdc_certificate') }}">
                        <p id="bmdc_certificate_hint" class="text-xs text-slate-500">JPG, PNG, WEBP or PDF, up to 5 MB.</p>
                        @error('bmdc_certificate')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                            <x-form.password size="lg" name="password" placeholder="At least 6 characters" autocomplete="new-password" :invalid="$errors->has('password')" />
                            @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@else<p class="text-xs text-slate-500">At least 6 characters.</p>@enderror
                        </div>
                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm password</label>
                            <x-form.password size="lg" name="password_confirmation" placeholder="Re-enter your password" autocomplete="new-password" />
                        </div>
                    </div>

                    <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? 'Creating account…' : 'Create account'">Create account</span></x-ui.button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600">
                    Already registered?
                    <a href="{{ locale_route('login') }}" class="font-medium text-brand-700 hover:underline">Log in</a>
                </p>
            </div>
        </div>
    </div>
</x-layouts.public>
