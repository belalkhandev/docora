<x-admin.layout :title="$hospital ? 'Edit '.$hospital->name : 'Add hospital'">
    
    <form method="POST" action="{{ $hospital ? route('admin.hospitals.update', $hospital->id) : route('admin.hospitals.store') }}" class="mt-6 max-w-3xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        @if ($hospital) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Name" :value="$hospital?->name" required />
            <x-form.input name="name_bn" label="Name (বাংলা)" :value="$hospital?->name_bn" />
            <x-form.select name="ownership" label="Ownership" :options="['Private' => 'Private', 'Government' => 'Government']" :value="$hospital?->ownership" />
            <div>
                <label for="area" class="mb-1 block text-sm font-medium">Area</label>
                <select id="area" name="area" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($areas as $area)
                        <option value="{{ $area->slug }}" @selected(old('area', $hospital?->area?->slug) === $area->slug)>{{ $area->name }}, {{ $area->city }}</option>
                    @endforeach
                </select>
                @error('area')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <x-form.input name="phone" label="Phone" :value="$hospital?->phone" required />
            <x-form.input name="emergency_phone" label="Emergency phone" :value="$hospital?->emergency_phone" />
            <x-form.input name="website" type="url" label="Website" :value="$hospital?->website" />
            <x-form.input name="established" type="number" label="Established (year)" :value="$hospital?->established" />
            <x-form.input name="beds" type="number" label="Beds" :value="$hospital?->beds" />
        </div>
        <x-form.input name="address" label="Address" :value="$hospital?->address" required />
        <x-form.textarea name="about" label="About" rows="4" :value="$hospital?->about" />
        <x-form.textarea name="about_bn" label="About (বাংলা)" rows="3" :value="$hospital?->about_bn" />
        <x-form.textarea name="departments" label="Departments (comma or line separated)" rows="3" :value="$hospital ? implode(', ', $hospital->departments) : ''" />
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="featured" value="0"><input type="checkbox" name="featured" value="1" @checked(old('featured', $hospital?->featured)) class="rounded border-slate-300"> Featured on the home page</label>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.hospitals.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Cancel</a>
            <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Save</button>
        </div>
    </form>
</x-admin.layout>
