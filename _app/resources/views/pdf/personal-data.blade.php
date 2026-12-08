<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<style>
body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #171717; }
h1 { font-size: 16px; margin: 0 0 4px; }
h2 { font-size: 12px; margin: 16px 0 4px; border-bottom: 1px solid #d4d4d4; padding-bottom: 2px; }
table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
th, td { text-align: left; border: 1px solid #e5e5e5; padding: 3px 4px; vertical-align: top; }
th { background: #f5f5f5; }
</style>
</head>
<body>
<h1>{{ $brand }} — {{ __('customer.privacy.pdf_title', [], $locale) }}</h1>
<p>{{ $generatedAt }}</p>
<h2>{{ __('customer.privacy.sections.profile', [], $locale) }}</h2>
<table>
@foreach ($profile as $row)
    <tr><th style="width:28%">{{ $row['label'] }}</th><td>{!! nl2br(e($row['value'])) !!}</td></tr>
@endforeach
</table>
@foreach ($sections as $section)
    <h2>{{ __('customer.privacy.sections.'.$section['key'], [], $locale) }} ({{ count($section['records']) }})</h2>
    @foreach ($section['records'] as $record)
        <table>
        @foreach ($record as $row)
            <tr><th style="width:28%">{{ $row['label'] }}</th><td>{!! nl2br(e($row['value'])) !!}</td></tr>
        @endforeach
        </table>
    @endforeach
@endforeach
</body>
</html>
