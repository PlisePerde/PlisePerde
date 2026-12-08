<x-mail.layout :preferences="false" :locale="app()->getLocale()" :brand="$brand">
<x-slot:title>{{ $title }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ $title }}</h1>
<p style="margin:0;white-space:pre-line">{{ $detail }}</p>
<x-slot:footer>{{ $brand }}</x-slot:footer>
</x-mail.layout>
