@props(['c', 'compact' => false])

<div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
    <div class="min-w-0 rounded-[10px] border border-slate-200 {{ $compact ? 'px-3 py-2.5' : 'px-3.5 py-3' }}">
        <span class="text-[0.6875rem] font-bold uppercase tracking-[0.08em] text-slate-500">{{ ui('doctorSite.chambers.feeLabel') }}</span>
        <span class="mt-0.5 block break-words font-bold text-slate-900 {{ $compact ? 'text-[0.9375rem]' : 'text-base' }}">@if ($c['fee'] !== null){{ $c['fee'] }} <small class="text-xs font-medium text-slate-500">/ {{ ui('doctorSite.chambers.visit') }}</small>@else{{ ui('doctorSite.chambers.feeUnknown') }}@endif</span>
    </div>
    @if (! $c['hoursNote'])
    <div class="min-w-0 rounded-[10px] border border-slate-200 {{ $compact ? 'px-3 py-2.5' : 'px-3.5 py-3' }}">
        <span class="text-[0.6875rem] font-bold uppercase tracking-[0.08em] text-slate-500">{{ ui('doctorSite.chambers.nextVisit') }}</span>
        <span class="mt-0.5 block break-words font-bold text-slate-900 {{ $compact ? 'text-[0.9375rem]' : 'text-base' }}"><span x-text="next({{ $c['id'] }})?.label ?? '—'">—</span> <small class="text-xs font-medium text-slate-500" x-text="next({{ $c['id'] }})?.hours ?? ''"></small></span>
    </div>
    @endif
    @if ($c['phone'])
        <div class="col-span-2 min-w-0 rounded-[10px] border border-slate-200 sm:col-span-1 {{ $compact ? 'px-3 py-2.5' : 'px-3.5 py-3' }}">
            <span class="text-[0.6875rem] font-bold uppercase tracking-[0.08em] text-slate-500">{{ ui('doctorSite.chambers.phone') }}</span>
            <a href="tel:{{ $c['tel'] }}" class="mt-0.5 block break-words font-bold text-slate-900 hover:text-brand-700 {{ $compact ? 'text-[0.9375rem]' : 'text-base' }}">{{ $c['phone'] }}</a>
        </div>
    @endif
</div>
