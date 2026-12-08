<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ $heading }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ $heading }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ $greeting }}</p>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ $body }}</p>
@if ($url)
<x-mail.button :url="$url" :label="$button" />
@endif
<x-slot:footer>{{ $footer }}</x-slot:footer>
</x-mail.layout>
