@props(['rows' => [], 'struck' => []])
@php
    $rows = array_filter($rows, fn ($value): bool => $value !== null && $value !== '');
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px;border:1px solid #e2e8f0;border-radius:10px;border-collapse:separate;font-size:14px">
@foreach ($rows as $name => $value)
<tr>
<td valign="top" style="padding:13px 18px;color:#64748b;{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}">{{ $name }}</td>
<td valign="top" align="right" style="padding:13px 18px;font-weight:600;{{ in_array($name, $struck, true) ? 'color:#64748b;text-decoration:line-through;' : 'color:#0f172a;' }}{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}">{{ $value }}</td>
</tr>
@endforeach
</table>
