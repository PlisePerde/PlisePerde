<table class="plain" style="margin:0 0 5mm"><tr>
<td>
@if ($identity['logo'])
<img src="{{ $identity['logo'] }}" alt="{{ $identity['name'] }}" style="max-height:14mm;max-width:60mm"><br>
@endif
<span class="brand" style="color: {{ $identity['color'] }}">{{ $identity['name'] }}</span>
</td>
<td class="right muted small">{{ $identity['url'] }}</td>
</tr></table>
