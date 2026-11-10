<x-mail.layout :label="__('mail.verification.label')" :footer="__('mail.footer.verification', ['app' => config('app.name')])">
<x-mail.heading :title="__('mail.verification.title')" :intro="__('mail.verification.intro', ['name' => $name, 'app' => config('app.name')])" />
<div style="margin-top:22px;padding:26px 20px;border-radius:10px;background:#eff7ff;text-align:center">
<div style="font-family:'Courier New',Courier,monospace;font-size:44px;line-height:1;font-weight:700;letter-spacing:0.24em;color:#0066d1">{{ $code }}</div>
<div style="margin-top:8px;font-size:13px;font-weight:600;color:#475569">{{ __('mail.verification.expires', ['minutes' => $minutes]) }}</div>
</div>
<x-mail.note>{{ __('mail.verification.note', ['app' => config('app.name')]) }}</x-mail.note>
</x-mail.layout>
