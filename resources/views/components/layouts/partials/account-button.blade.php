{{-- The one login button of the site. Someone already logged in gets the way to their own pages instead. --}}
@php
    $class = 'inline-flex h-11 min-w-0 items-center justify-center whitespace-nowrap rounded-md border border-slate-300 px-4 text-sm font-semibold text-brand-700 transition-colors hover:border-brand-600 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
@endphp
@auth
    <a href="{{ auth()->user()->role->homePath() }}" class="{{ $class }}"><span class="max-w-[7rem] truncate">{{ auth()->user()->name }}</span></a>
@elseif (session()->has(\App\Modules\Portal\Http\Middleware\EnsurePatientSession::KEY))
    <a href="{{ url('/patient') }}" class="{{ $class }}">{{ ui('header.myHealth') }}</a>
@else
    <a href="{{ locale_route('login') }}" class="{{ $class }}">{{ ui('header.login') }}</a>
@endauth
