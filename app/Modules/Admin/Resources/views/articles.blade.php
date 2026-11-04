<x-admin.layout title="Articles">
    
    <form method="GET" class="mt-4 flex gap-2">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        </select>
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Filter</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Title</th><th class="px-4 py-3">Author</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($posts as $post)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $post->title }}<div class="text-xs font-normal text-slate-500">{{ $post->category }}</div></td>
                        <td class="px-4 py-3">{{ $post->first_name }} {{ $post->last_name }}</td>
                        <td class="px-4 py-3">{{ $post->status }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.articles.update', $post->id) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $post->status === 'published' ? 'draft' : 'published' }}">
                                <button class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">{{ $post->status === 'published' ? 'Unpublish' : 'Publish' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $posts->links() }}</div>
</x-admin.layout>
