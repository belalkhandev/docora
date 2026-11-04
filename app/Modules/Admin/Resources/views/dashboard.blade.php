<x-admin.layout title="Overview">
    
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($doctorStats as $status => $count)
            <a href="{{ route('admin.doctors.index', ['status' => $status]) }}" class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-brand-400">
                <p class="text-sm capitalize text-slate-500">{{ $status }} doctors</p>
                <p class="mt-2 text-3xl font-semibold">{{ $count }}</p>
            </a>
        @endforeach
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Users</p><p class="mt-2 text-3xl font-semibold">{{ $totals['users'] }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Appointments today</p><p class="mt-2 text-3xl font-semibold">{{ $totals['appointments_today'] }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Reviews</p><p class="mt-2 text-3xl font-semibold">{{ $totals['reviews'] }}</p></div>
    </div>

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-semibold">Awaiting approval</h2>
        @forelse ($pending as $doctor)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 py-3 first:mt-3">
                <div>
                    <p class="font-medium">{{ $doctor->title }} {{ $doctor->first_name }} {{ $doctor->last_name }} <span class="text-sm text-slate-500">· {{ $doctor->specialty->name }}</span></p>
                    <p class="text-sm text-slate-500">{{ $doctor->email }} · Reg. {{ $doctor->registration_number }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.doctors.edit', $doctor->id) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Review</a>
                    <form method="POST" action="{{ route('admin.doctors.status', $doctor->id) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="published">
                        <button class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-700">Approve</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">Nothing is waiting for review.</p>
        @endforelse
    </section>
</x-admin.layout>
