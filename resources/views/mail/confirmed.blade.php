<x-mail.layout :label="__('mail.ref', ['ref' => $data['reference']])" :footer="__('mail.footer.appointment', ['app' => config('app.name'), 'doctor' => $data['doctor']])">
<x-mail.heading tone="success" :pill="__('mail.confirmed.pill')" :title="__('mail.confirmed.title')" :intro="__('mail.confirmed.intro', ['patient' => $data['patient'], 'doctor' => $data['doctor']])" />
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px">
<tr>
<td width="{{ $data['time'] ? '50%' : '100%' }}" valign="top" style="padding-right:{{ $data['time'] ? '6px' : '0' }}">
<div style="padding:18px 20px;border-radius:10px;background:#eff7ff">
<div style="font-size:12px;font-weight:600;color:#475569">{{ __('mail.labels.serial') }}</div>
<div style="margin-top:4px;font-size:40px;line-height:1;font-weight:800;color:#0066d1">{{ $data['serial'] }}</div>
</div>
</td>
@if ($data['time'])
<td width="50%" valign="top" style="padding-left:6px">
<div style="padding:18px 20px;border-radius:10px;background:#eff7ff">
<div style="font-size:12px;font-weight:600;color:#475569">{{ __('mail.labels.expected') }}</div>
<div style="margin-top:4px;font-size:40px;line-height:1;font-weight:800;color:#0066d1">{{ $data['time'] }}</div>
</div>
</td>
@endif
</tr>
</table>
<x-mail.rows :rows="[
    __('mail.labels.doctor') => $data['doctor'],
    __('mail.labels.date') => $data['date'],
    __('mail.labels.session') => $data['session'],
    __('mail.labels.chamber') => $data['chamber'],
    __('mail.labels.address') => $data['address'],
    __('mail.labels.fee') => $data['fee'],
]" />
<x-mail.note>{{ __('mail.confirmed.note') }}@if ($data['phone']) {{ __('mail.confirmed.call', ['phone' => $data['phone']]) }}@endif</x-mail.note>
<x-mail.button :href="$data['profile_url']">{{ __('mail.confirmed.cta') }}</x-mail.button>
</x-mail.layout>
