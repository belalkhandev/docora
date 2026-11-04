<x-admin.layout title="Users">
    
    <form method="GET" class="mt-4 flex flex-wrap gap-2">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Name, email or phone" class="min-w-64 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="role" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All roles</option>
            @foreach (['admin', 'doctor', 'assistant', 'patient'] as $role)
                <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Filter</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Contact</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Active</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}<div class="text-xs text-slate-500">{{ $user->phone }}</div></td>
                        <td class="px-4 py-3">{{ $user->role->value }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="active" value="{{ $user->is_active ? 0 : 1 }}">
                                <button class="rounded-lg border px-3 py-1 text-xs {{ $user->is_active ? 'border-emerald-200 text-emerald-700' : 'border-red-200 text-red-700' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-admin.layout>
