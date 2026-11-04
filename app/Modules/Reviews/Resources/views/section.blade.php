<section id="reviews" x-data="{ rating: {{ (int) old('rating', 5) }} }">
    <h2 class="text-xl font-semibold">{{ __('reviews::messages.title') }}</h2>

    @if (session('status'))
        <p class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if ($reviewSummary['count'] > 0)
        <div class="mt-4 flex flex-wrap items-center gap-6 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-center">
                <p class="text-4xl font-bold">{{ number_format($reviewSummary['average'], 1) }}</p>
                <x-rating :value="$reviewSummary['average']" :count="$reviewSummary['count']" />
            </div>
            <ul class="min-w-48 flex-1 space-y-1 text-sm">
                @foreach ($reviewSummary['distribution'] as $stars => $total)
                    <li class="flex items-center gap-2">
                        <span class="w-4">{{ $stars }}</span>
                        <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="block h-full bg-amber-400" style="width: {{ $reviewSummary['count'] ? round($total / $reviewSummary['count'] * 100) : 0 }}%"></span></span>
                        <span class="w-8 text-right text-slate-500">{{ $total }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <ul class="mt-4 space-y-4">
            @foreach ($reviews as $review)
                <li class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <strong>{{ $review->patient_name }}</strong>
                        <time datetime="{{ $review->created_at }}" class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($review->created_at)->locale(app()->getLocale())->isoFormat('D MMM YYYY') }}</time>
                    </div>
                    <div class="mt-1 flex items-center gap-2">
                        <x-rating :value="$review->rating" />
                        @if ($review->verified)
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700">{{ __('reviews::messages.verified') }}</span>
                        @endif
                    </div>
                    <p class="mt-2 text-slate-700">{{ $review->comment }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $reviews->links() }}</div>
    @else
        <p class="mt-3 text-slate-600">{{ __('reviews::messages.none') }}</p>
    @endif

    <form method="POST" action="{{ locale_route('doctors.reviews.store', ['doctor' => $doctor->slug]) }}" class="mt-8 space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        @csrf
        <h3 class="font-semibold">{{ __('reviews::messages.write') }}</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="patient_name" :label="__('reviews::messages.name')" required />
            <x-form.input name="phone" type="tel" :label="__('reviews::messages.phone')" required />
        </div>
        <p class="-mt-2 text-xs text-slate-500">{{ __('reviews::messages.phone_hint') }}</p>

        <div>
            <span class="mb-1 block text-sm font-medium">{{ __('reviews::messages.rating') }}</span>
            <div class="flex gap-1" role="radiogroup">
                @foreach (range(1, 5) as $value)
                    <label class="cursor-pointer text-3xl leading-none" :class="rating >= {{ $value }} ? 'text-amber-400' : 'text-slate-300'">
                        <input type="radio" name="rating" value="{{ $value }}" x-model.number="rating" class="sr-only">★
                    </label>
                @endforeach
            </div>
            @error('rating')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="comment" class="mb-1 block text-sm font-medium">{{ __('reviews::messages.comment') }}</label>
            <textarea id="comment" name="comment" rows="4" maxlength="1000" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('comment') }}</textarea>
            @error('comment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <x-form.button>{{ __('reviews::messages.submit') }}</x-form.button>
    </form>
</section>
