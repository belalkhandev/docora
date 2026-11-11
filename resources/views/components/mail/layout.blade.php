@props(['label' => null, 'footer' => ''])
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f1f5f9">
<tr>
<td align="center" style="padding:32px 16px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;font-family:'Plus Jakarta Sans','Anek Bangla',Arial,Helvetica,sans-serif;color:#0f172a">
<tr>
<td style="padding:22px 32px;border-bottom:1px solid #e2e8f0">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
<tr>
<td align="left" style="font-size:20px;font-weight:800;color:#0066d1"><img src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}" height="28" style="height:28px;width:auto;display:block;border:0"></td>
<td align="right" style="font-size:12px;font-weight:600;color:#64748b">{{ $label }}</td>
</tr>
</table>
</td>
</tr>
<tr>
<td style="padding:32px">
{{ $slot }}
</td>
</tr>
<tr>
<td style="padding:20px 32px;border-top:1px solid #e2e8f0;background:#f8fafc;border-radius:0 0 12px 12px;font-size:12px;line-height:1.6;color:#64748b">{{ $footer }}</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
