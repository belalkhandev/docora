@php($impersonating = auth()->check() && session()->has(\App\Modules\Auth\Services\ImpersonationService::SESSION_KEY))

@if ($impersonating)
    <div role="status" class="sticky top-0 z-[60] flex min-h-9 flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-amber-500 px-4 py-1.5 text-sm font-medium text-amber-950">
        <span>{{ __('auth::messages.impersonating', ['name' => auth()->user()->name]) }}</span>
        <form method="POST" action="{{ route('admin.impersonate.stop') }}">
            @csrf
            <button type="submit" class="rounded-md bg-amber-950 px-2.5 py-1 text-xs font-semibold text-amber-50 hover:bg-amber-900">{{ __('auth::messages.impersonation_exit') }}</button>
        </form>
    </div>
@endif
