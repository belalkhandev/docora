<x-admin.layout title="Hospitals">
    <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('admin.hospitals.create') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Add hospital</a>
    </div>

    <form method="GET" class="mt-4 flex gap-2">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by name" class="min-w-64 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Search</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Location</th><th class="px-4 py-3">Type</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($hospitals as $hospital)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $hospital->name }} @if ($hospital->featured)<span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">featured</span>@endif</td>
                        <td class="px-4 py-3">{{ $hospital->area->name }}, {{ $hospital->city->name }}</td>
                        <td class="px-4 py-3">{{ $hospital->ownership }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.hospitals.edit', $hospital->id) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">Edit</a>
                                <form method="POST" action="{{ route('admin.hospitals.destroy', $hospital->id) }}" onsubmit="return confirm('Delete {{ $hospital->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg border border-red-200 px-3 py-1 text-xs text-red-700 hover:bg-red-50">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $hospitals->links() }}</div>
</x-admin.layout>
