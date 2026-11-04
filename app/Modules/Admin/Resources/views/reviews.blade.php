<x-admin.layout title="Reviews">
    
    <form method="GET" class="mt-4 flex flex-wrap gap-2">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Patient or doctor name" class="min-w-64 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">All</option>
            <option value="published" @selected(request('status') === 'published')>Published</option>
            <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
        </select>
        <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Filter</button>
    </form>

    <div class="mt-4 space-y-3">
        @foreach ($reviews as $review)
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p><strong>{{ $review->patient_name }}</strong> → <a class="text-brand-700 hover:underline" href="{{ route('doctors.show', $review->doctor_slug) }}">{{ $review->first_name }} {{ $review->last_name }}</a> · {{ $review->rating }}★ @if ($review->verified)<span class="text-xs text-emerald-700">verified</span>@endif</p>
                    <form method="POST" action="{{ route('admin.reviews.update', $review->id) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="visible" value="{{ $review->status === 'published' ? 0 : 1 }}">
                        <button class="rounded-lg border border-slate-300 px-3 py-1 text-xs hover:bg-slate-50">{{ $review->status === 'published' ? 'Hide' : 'Show' }}</button>
                    </form>
                </div>
                <p class="mt-2 text-sm text-slate-700">{{ $review->comment }}</p>
            </article>
        @endforeach
    </div>
    <div class="mt-4">{{ $reviews->links() }}</div>
</x-admin.layout>
