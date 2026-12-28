@php
    $control = 'w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
    $err = fn (string $field) => $errors->has($field) ? 'border-rose-400' : '';
    $titles = array_combine(App\Modules\Doctors\Data\RegisterDoctorData::TITLES, App\Modules\Doctors\Data\RegisterDoctorData::TITLES);
    $genders = collect(['male', 'female', 'other'])->mapWithKeys(fn (string $gender): array => [$gender => __("doctors::messages.register_form.{$gender}")]);
@endphp

<x-layouts.public>
    <div class="bg-paper">
        <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="mx-auto max-w-[44.5rem] rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">{{ __('doctors::messages.register_form.title') }}</h1>
                <p class="mt-2 text-sm text-slate-600">{{ __('doctors::messages.register_form.text') }}</p>

                <form method="POST" action="{{ locale_route('register.store') }}" enctype="multipart/form-data" x-data="apiForm({ url: @js(url('/api/v1/doctor/register')) })" @submit.prevent="submit($event)" class="mt-8 space-y-4">
                    @csrf
                    <fieldset class="space-y-1.5">
                        <legend class="block text-sm font-medium text-slate-700">{{ __('doctors::messages.register_form.name') }}</legend>
                        <div class="grid grid-cols-[8.5rem_1fr] gap-2">
                            <x-form.dropdown size="lg" name="title" :options="$titles" value="Dr." :placeholder="__('doctors::messages.register_form.name_title')" :invalid="$errors->has('title')" />
                            <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" placeholder="{{ __('doctors::messages.register_form.name_hint') }}" autocomplete="name" aria-label="{{ __('doctors::messages.register_form.name') }}" class="{{ $control }} h-11 {{ $err('full_name') }}">
                        </div>
                        @error('title')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        @error('full_name')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input size="lg" name="email" type="email" :label="__('doctors::messages.register_form.email')" placeholder="you@example.com" autocomplete="email" />
                        <x-form.input size="lg" name="phone" type="tel" :label="__('doctors::messages.register_form.phone')" placeholder="+880 1XXX XXXXXX" autocomplete="tel" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <fieldset class="space-y-1.5">
                            <legend class="block text-sm font-medium text-slate-700">{{ __('doctors::messages.register_form.gender') }}</legend>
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
                            <legend class="block text-sm font-medium text-slate-700">{{ __('doctors::messages.register_form.type') }}</legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (App\Modules\Doctors\Enums\DoctorType::cases() as $type)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="doctor_type" value="{{ $type->value }}" required class="peer sr-only" @checked(old('doctor_type', 'medical') === $type->value)>
                                        <span class="flex h-11 items-center justify-center rounded-md border border-slate-200 bg-white text-sm font-medium text-slate-600 transition-colors hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/30 {{ $err('doctor_type') }}">{{ __("doctors::messages.register_form.{$type->value}") }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('doctor_type')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                        </fieldset>
                    </div>

                    <x-form.input size="lg" name="registration_number" :label="__('doctors::messages.register_form.bmdc')" :placeholder="__('doctors::messages.register_form.bmdc_hint')" />

                    <div class="space-y-1.5">
                        <label for="bmdc_certificate" class="block text-sm font-medium text-slate-700">{{ __('doctors::messages.register_form.certificate') }}</label>
                        <input id="bmdc_certificate" name="bmdc_certificate" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" aria-describedby="bmdc_certificate_hint" class="{{ $control }} h-11 py-[0.3125rem] file:mr-3 file:h-8 file:cursor-pointer file:rounded file:border-0 file:bg-brand-50 file:px-3 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 {{ $err('bmdc_certificate') }}">
                        <p id="bmdc_certificate_hint" class="text-xs text-slate-500">{{ __('doctors::messages.register_form.certificate_hint') }}</p>
                        @error('bmdc_certificate')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="password" class="block text-sm font-medium text-slate-700">{{ __('doctors::messages.register_form.password') }}</label>
                            <x-form.password size="lg" name="password" :placeholder="__('doctors::messages.register_form.password_hint')" autocomplete="new-password" :invalid="$errors->has('password')" />
                            @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@else<p class="text-xs text-slate-500">{{ __('doctors::messages.register_form.password_hint') }}</p>@enderror
                        </div>
                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">{{ __('doctors::messages.register_form.repeat') }}</label>
                            <x-form.password size="lg" name="password_confirmation" :placeholder="__('doctors::messages.register_form.repeat_hint')" autocomplete="new-password" />
                        </div>
                    </div>

                    <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js(__('doctors::messages.register_form.busy')) : @js(__('doctors::messages.register_form.submit'))">{{ __('doctors::messages.register_form.submit') }}</span></x-ui.button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600">
                    {{ __('doctors::messages.register_form.registered') }}
                    <a href="{{ locale_route('login') }}" class="font-medium text-brand-700 hover:underline">{{ __('doctors::messages.register_form.login') }}</a>
                </p>
            </div>
        </div>
    </div>
</x-layouts.public>
