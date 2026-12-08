<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
@page { margin: 18mm 16mm; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #171717; }
h1 { font-size: 15pt; margin: 0 0 6mm; }
p { margin: 0 0 4mm; line-height: 1.45; }
h2, h3 { margin: 6mm 0 3mm; }
ul, ol { margin: 0 0 4mm; }
table { border-collapse: collapse; margin: 0 0 4mm; }
th, td { border: 0.2mm solid #737373; padding: 1.5mm; text-align: left; }
</style>
</head>
<body>
<h1>{{ $title }}</h1>
{{ $body }}
</body>
</html>
