<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ $book['title'] }} | {{ $identity['name'] }}</title>
<meta name="author" content="{{ $identity['name'] }}">
<style>
@page { margin: 14mm 15mm 18mm; }
body { font-family: 'DejaVu Sans', sans-serif; color: #111827; font-size: 8.5pt; line-height: 1.35; margin: 0; }
h1 { font-size: 24pt; line-height: 1.15; margin: 0; }
h2 { font-size: 13pt; line-height: 1.2; margin: 0; }
p { margin: 0; }
table { width: 100%; border-collapse: collapse; }
td { vertical-align: top; padding: 0; }
.muted { color: #4b5563; }
.rule { border-top: 1px solid #111827; }
.page { page-break-before: always; }
.keep { page-break-inside: avoid; }
.right { text-align: right; }
.strong { font-weight: bold; }
.fact { font-size: 11pt; font-weight: bold; }
.leaf { border-top: 2mm solid #111827; width: 100%; }
.cell { padding: 0 3.5mm 4.5mm 0; }
.name { padding-top: 1.5mm; }
</style>
</head>
<body>
<table><tr>
<td class="strong" style="font-size: 11pt; color: {{ $identity['color'] }}">@if ($identity['logo'])<img src="{{ $identity['logo'] }}" alt="{{ $identity['name'] }}" style="max-height: 11mm; max-width: 55mm">@else{{ $identity['name'] }}@endif</td>
<td class="right muted">{{ $home }}</td>
</tr></table>
@if ($cover !== null)
<img src="{{ $cover }}" alt="" style="width: 210mm; margin: 6mm 0 0 -15mm">
@endif
<div style="margin-top: 8mm">
<h1>{{ $book['title'] }}</h1>
<table style="margin: 2mm 0 7mm"><tr>
<td class="muted" style="font-size: 11pt">{{ trans_choice('catalogue.fabric_count', $book['fabricCount'], ['count' => $book['fabricCount']], $locale) }}, {{ trans_choice('catalogue.series_count', count($book['series']), ['count' => count($book['series'])], $locale) }}</td>
@if ($book['updated'] !== null)
<td class="right muted" style="padding-top: 1mm">{{ __('catalogue.updated', ['date' => $book['updated']['date']], $locale) }}</td>
@endif
</tr></table>
</div>
<table class="rule"><tr>
@foreach ($book['series'] as $series)
<td style="padding: 3mm 3mm 0 0"><span class="muted">{{ $series['name'] }}</span><br><span class="fact">{{ trans_choice('catalogue.fabric_count', count($series['fabrics']), ['count' => count($series['fabrics'])], $locale) }}</span></td>
@endforeach
<td style="padding-top: 3mm"><span class="muted">{{ $texts['largest'] }}</span><br><span class="fact">{{ $book['largest'] }}</span></td>
</tr></table>

@foreach ($book['series'] as $series)
{{-- A long series opens a page; short ones share one. --}}
<div @class(['keep' => ! $series['isLong'], 'page' => $loop->first || $series['isLong'] || $book['series'][$loop->index - 1]['isLong']]) @style(['margin-top: 5mm' => ! $loop->first && ! $series['isLong'] && ! $book['series'][$loop->index - 1]['isLong']])>
<table class="rule"><tr>
<td style="padding: 4mm 8mm 5mm 0">
<h2>{{ $series['name'] }}</h2>
@if ($series['line'] !== null)
<p style="font-size: 9.5pt; margin: 1.5mm 0">{{ $series['line'] }}</p>
@endif
<p class="muted">{{ trans_choice('catalogue.fabric_count', count($series['fabrics']), ['count' => count($series['fabrics'])], $locale) }} · {{ __('catalogue.width', ['range' => $series['width']], $locale) }} · {{ __('catalogue.height', ['range' => $series['height']], $locale) }}</p>
</td>
@if ($series['picture'] !== null && count($book['series']) > 1)
<td style="width: 46mm; padding: 4mm 0 5mm"><img src="{{ $series['picture'] }}" alt="" style="width: 46mm"></td>
@endif
</tr></table>
<table>
@foreach (array_chunk($series['fabrics'], $columns) as $row)
<tr class="keep">
@foreach (array_pad($row, $columns, null) as $fabric)
<td class="cell" style="width: {{ round(100 / $columns, 2) }}%">@if ($fabric !== null)<div class="leaf"></div><img src="{{ $fabric['picture'] }}" alt="{{ $fabric['label'] }}" style="width: 100%"><p class="name"><span class="muted">{{ $fabric['number'] }}</span> <span class="strong">{{ $fabric['name'] }}</span>@if ($fabric['image'] === null)<br><span class="muted">{{ $texts['drawn_mark'] }}</span>@endif</p>@endif</td>
@endforeach
</tr>
@endforeach
</table>
</div>
@endforeach

<div class="keep rule" style="margin-top: 5mm; padding-top: 4mm">
<table><tr>
@if ($samples !== null)
<td style="width: 50%; padding-right: 8mm"><h2>{{ $texts['print_samples_title'] }}</h2>@if ($sampleLimit !== null)<p style="margin: 1.5mm 0">{{ __('catalogue.print_samples_text', ['count' => $sampleLimit], $locale) }}</p>@endif<p class="strong">{{ $samples }}</p></td>
@endif
<td><h2>{{ $texts['print_order_title'] }}</h2><p style="margin: 1.5mm 0">{{ $texts['print_order_text'] }}</p><p class="strong">{{ $home }}</p>
<p>{{ implode(' · ', array_filter([$phone, $email])) }}</p></td>
</tr></table>
<p class="muted" style="margin-top: 4mm">{{ $texts['print_tone'] }}@if ($book['drawn']) {{ $texts['drawn_note'] }}@endif</p>
</div>
</body>
</html>
