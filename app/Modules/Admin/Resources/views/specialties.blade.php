<x-admin.layout title="Specialties">
    
    <form method="POST" action="{{ route('admin.specialties.store') }}" class="mt-4 flex flex-wrap items-end gap-2 rounded-2xl border border-slate-200 bg-white p-4">
        @csrf
        <div class="min-w-48 flex-1"><x-form.input name="name" label="Name" /></div>
        <div class="min-w-48 flex-1"><x-form.input name="name_bn" label="Name (বাংলা)" /></div>
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Add</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">বাংলা</th><th class="px-4 py-3">Doctors</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($specialties as $specialty)
                    <tr>
                        <td class="px-4 py-2" colspan="3">
                            <form method="POST" action="{{ route('admin.specialties.update', $specialty->id) }}" class="flex items-center gap-2">
                                @csrf @method('PUT')
                                <input name="name" value="{{ $specialty->name }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2 py-1">
                                <input name="name_bn" value="{{ $specialty->name_bn }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2 py-1">
                                <span class="w-12 text-center text-slate-500">{{ $specialty->doctors_count }}</span>
                                <button class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Save</button>
                            </form>
                        </td>
                        <td class="px-4 py-2 text-right">
                            <form method="POST" action="{{ route('admin.specialties.destroy', $specialty->id) }}" onsubmit="return confirm('Delete {{ $specialty->name }}?')">
                                @csrf @method('DELETE')
                                <button class="rounded-lg border border-red-200 px-3 py-1 text-xs text-red-700 hover:bg-red-50">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin.layout>
