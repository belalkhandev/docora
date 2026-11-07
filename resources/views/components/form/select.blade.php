@props(['name', 'label', 'options', 'value' => null, 'placeholder' => null, 'searchable' => false])

<div class="space-y-1.5">
    <x-form.dropdown :name="$name" :label="$label" :options="$options" :value="$value" :placeholder="$placeholder ?? 'Select'" :searchable="$searchable" :invalid="$errors->has($name)" {{ $attributes }} />
    @error($name)
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
