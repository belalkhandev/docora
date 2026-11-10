<x-mail.layout :label="__('mail.ref', ['ref' => $data['reference']])" :footer="__('mail.footer.appointment', ['app' => config('app.name'), 'doctor' => $data['doctor']])">
<x-mail.heading tone="danger" :pill="__('mail.cancelled.pill')" :title="__('mail.cancelled.title')" :intro="__('mail.cancelled.intro', ['patient' => $data['patient'], 'doctor' => $data['doctor']])" />
<x-mail.rows :struck="[__('mail.labels.cancelled_visit')]" :rows="[
    __('mail.labels.doctor') => $data['doctor'],
    __('mail.labels.cancelled_visit') => $data['date'],
    __('mail.labels.chamber') => $data['chamber'],
]" />
<x-mail.note>@if ($data['phone']){{ __('mail.cancelled.call', ['phone' => $data['phone']]) }} @endif{{ __('mail.cancelled.note') }}</x-mail.note>
@if ($data['book_url'])
<x-mail.button :href="$data['book_url']">{{ __('mail.cancelled.cta') }}</x-mail.button>
@endif
</x-mail.layout>
