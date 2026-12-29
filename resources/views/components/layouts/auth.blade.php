<x-layouts.public>
    <div class="relative isolate">
        <div aria-hidden="true" class="absolute inset-x-0 top-0 -z-10 h-72 bg-brand-100"></div>
        <div class="mx-auto max-w-[40rem] px-4 pb-16 pt-10 sm:pb-24 sm:pt-16">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-brand-900/10 sm:p-12">{{ $slot }}</div>
        </div>
    </div>
</x-layouts.public>
