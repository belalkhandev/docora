@php($copy = ui('doctorSite.articles'))

<x-layouts.doctor :doctor="$doctor">
    <article class="bg-white">
        <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16">
            <a href="{{ locale_route('doctors.blogs.index', ['doctor' => $doctor->slug]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900">
                <x-lucide-arrow-left class="h-4 w-4" />
                {{ $copy['all'] }}
            </a>

            <p class="mt-8 text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $post->category }}</p>
            <h1 class="mt-3 font-display text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-5xl">{{ $post->title }}</h1>

            <div class="mt-8 flex items-center gap-4 border-y border-slate-200 py-5">
                <x-doctor.avatar :src="$doctor->photo_url" :initials="$doctor->initials" :alt="$doctor->name" size="md" />
                <div class="min-w-0 text-sm">
                    <a href="{{ $doctor->url }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $doctor->name }}</a>
                    <p class="text-slate-500">{{ $doctor->specialtyNames() }} · {{ ui_date($post->published_at) }} · {{ ui('common.minRead', ['count' => ui_number($post->read_minutes)]) }}</p>
                </div>
            </div>

            @if ($post->cover_image_url)
                <div class="relative mt-8 aspect-[16/9] overflow-hidden rounded-lg bg-brand-50">
                    <img src="{{ $post->cover_image_url }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                </div>
            @endif

            <div class="article-body mt-8">{!! $post->content_html !!}</div>

            @if ($doctor->accepts_appointments)
            <aside class="mt-14 flex flex-col gap-5 rounded-lg bg-brand-50 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                <div>
                    <p class="font-display text-xl font-bold text-slate-900">{{ $copy['askTitle'] }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ ui('doctorSite.articles.askText', ['name' => $doctor->name]) }}</p>
                </div>
                <x-ui.button :href="locale_route('doctors.book', ['doctor' => $doctor->slug])" class="h-11 px-5">
                    <x-lucide-calendar-days class="h-4 w-4" />
                    {{ ui('common.makeAppointment') }}
                </x-ui.button>
            </aside>
            @endif
        </div>
    </article>

    @if ($others)
        <section class="border-t border-slate-200 py-14">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900">{{ ui('doctorSite.articles.more', ['name' => $doctor->name]) }}</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                    @foreach ($others as $item)
                        <x-blog.card :post="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.doctor>
