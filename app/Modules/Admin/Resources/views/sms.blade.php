<x-admin.layout title="SMS log">
    
    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Time</th><th class="px-4 py-3">To</th><th class="px-4 py-3">Kind</th><th class="px-4 py-3">Message</th><th class="px-4 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $log->created_at->format('d M H:i') }}</td>
                        <td class="px-4 py-3">{{ $log->recipient }}</td>
                        <td class="px-4 py-3">{{ $log->kind }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->body }}</td>
                        <td class="px-4 py-3"><span class="{{ $log->status === 'failed' ? 'text-red-700' : 'text-slate-600' }}">{{ $log->status }}</span>@if ($log->error)<div class="text-xs text-red-600">{{ $log->error }}</div>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-admin.layout>
