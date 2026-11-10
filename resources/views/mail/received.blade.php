<x-mail.layout :label="__('mail.ref', ['ref' => $data['reference']])" :footer="__('mail.footer.appointment', ['app' => config('app.name'), 'doctor' => $data['doctor']])">
<x-mail.heading tone="warning" :pill="__('mail.received.pill')" :title="__('mail.received.title')" :intro="__('mail.received.intro', ['patient' => $data['patient'], 'doctor' => $data['doctor']])" />
<div style="margin-top:22px;padding:18px 20px;border-radius:10px;background:#eff7ff;font-size:14px">
<div style="font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#475569">{{ __('mail.received.next') }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
@foreach ([__('mail.received.step1'), __('mail.received.step2')] as $step)
<tr>
<td width="36" valign="top" style="padding-top:14px"><div style="width:24px;height:24px;border-radius:999px;background:#0066d1;color:#ffffff;font-size:12px;font-weight:700;line-height:24px;text-align:center">{{ $loop->iteration }}</div></td>
<td valign="top" style="padding-top:14px;line-height:1.6;color:#334155">{{ $step }}</td>
</tr>
@endforeach
</table>
</div>
<x-mail.rows :rows="[
    __('mail.labels.doctor') => $data['doctor'],
    __('mail.labels.requested_date') => $data['date'],
    __('mail.labels.session') => $data['session'],
    __('mail.labels.chamber') => $data['chamber'],
    __('mail.labels.address') => $data['address'],
]" />
<x-mail.note>{{ __('mail.received.note') }}@if ($data['phone']) {{ __('mail.received.call', ['phone' => $data['phone']]) }}@endif</x-mail.note>
</x-mail.layout>
