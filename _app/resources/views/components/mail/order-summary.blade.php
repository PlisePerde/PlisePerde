@props(['summary', 'locale'])
<h2 style="margin:24px 0 8px;font-size:15px">{{ __('mail.summary.title', [], $locale) }}</h2>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6;border-collapse:collapse">
@foreach ($summary['lines'] as $line)
<tr><td class="m-line" style="padding:6px 8px 6px 0;border-bottom:1px solid #e5e5e5">{{ $line['quantity'] }} × {{ $line['name'] }}@if ($line['size'])<br><span class="m-muted" style="color:#525252">{{ $line['size'] }}</span>@endif</td><td class="m-line" align="right" style="padding:6px 0;border-bottom:1px solid #e5e5e5;white-space:nowrap">{{ $line['total'] }}</td></tr>
@endforeach
@foreach ($summary['totals'] as $total)
<tr><td style="padding:2px 8px 2px 0;@if ($total['strong'])font-weight:700;@endif">{{ $total['label'] }}</td><td align="right" style="padding:2px 0;white-space:nowrap;@if ($total['strong'])font-weight:700;@endif">{{ $total['amount'] }}</td></tr>
@endforeach
</table>
