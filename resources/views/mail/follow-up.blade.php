<x-mail.layout :label="__('mail.follow_up.label')" :footer="__('mail.footer.follow_up', ['app' => config('app.name'), 'doctor' => $data['doctor']])">
<x-mail.heading tone="brand" :pill="trans_choice('mail.follow_up.pill', $data['days'], ['days' => $data['days_label']])" :title="__('mail.follow_up.title')" :intro="__('mail.follow_up.intro', ['patient' => $data['patient'], 'doctor' => $data['doctor']])" />
<div style="margin-top:22px;padding:18px 20px;border-radius:10px;background:#eff7ff">
<div style="font-size:12px;font-weight:600;color:#475569">{{ __('mail.labels.follow_up_date') }}</div>
<div style="margin-top:4px;font-size:28px;line-height:1.2;font-weight:800;color:#0066d1">{{ $data['date'] }}</div>
</div>
<x-mail.rows :rows="[
    __('mail.labels.doctor') => $data['doctor'],
    __('mail.labels.last_visit') => $data['last_visit'],
    __('mail.labels.note') => $data['note'],
]" />
@if ($data['book_url'])
<x-mail.button :href="$data['book_url']">{{ __('mail.follow_up.cta') }}</x-mail.button>
@endif
<p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#64748b">{{ __('mail.follow_up.ignore') }}</p>
</x-mail.layout>
