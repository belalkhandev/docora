<x-mail.layout :label="__('mail.ref', ['ref' => $data['reference']])" :footer="__('mail.footer.appointment', ['app' => config('app.name'), 'doctor' => $data['doctor']])">
<x-mail.heading tone="brand" :pill="__('mail.rescheduled.pill')" :title="__('mail.rescheduled.title')" :intro="__('mail.rescheduled.intro', ['patient' => $data['patient'], 'doctor' => $data['doctor']])" />
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px;font-size:14px">
<tr>
@if ($data['previous'])
<td width="50%" valign="top" style="padding-right:6px">
<div style="padding:16px 18px;border-radius:10px;border:1px solid #e2e8f0">
<div style="font-size:12px;font-weight:600;color:#64748b">{{ __('mail.labels.was') }}</div>
<div style="margin-top:6px;font-weight:600;color:#64748b;text-decoration:line-through">{{ $data['previous']['date'] }}</div>
@if ($data['previous']['line'])
<div style="margin-top:6px;color:#64748b;text-decoration:line-through">{{ $data['previous']['line'] }}</div>
@endif
</div>
</td>
@endif
<td width="{{ $data['previous'] ? '50%' : '100%' }}" valign="top" style="padding-left:{{ $data['previous'] ? '6px' : '0' }}">
<div style="padding:16px 18px;border-radius:10px;background:#eff7ff">
<div style="font-size:12px;font-weight:600;color:#475569">{{ __('mail.labels.now') }}</div>
<div style="margin-top:6px;font-weight:800;font-size:16px;color:#0066d1">{{ $data['short_date'] }}</div>
<div style="margin-top:6px;font-weight:600;color:#0f172a">{{ $data['line'] }}</div>
</div>
</td>
</tr>
</table>
<x-mail.rows :rows="[
    __('mail.labels.doctor') => $data['doctor'],
    __('mail.labels.session') => $data['session'],
    __('mail.labels.chamber') => $data['chamber'],
    __('mail.labels.address') => $data['address'],
]" />
@if ($data['phone'])
<x-mail.note>{{ __('mail.rescheduled.note', ['phone' => $data['phone']]) }}</x-mail.note>
@endif
<x-mail.button :href="$data['profile_url']">{{ __('mail.confirmed.cta') }}</x-mail.button>
</x-mail.layout>
