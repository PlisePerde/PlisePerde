<div class="footer muted small">
@foreach ($identity['business'] as $line)
<div>{{ $line }}</div>
@endforeach
@if ($identity['commercial'] !== [])
<div>{{ implode(' · ', $identity['commercial']) }}</div>
@endif
</div>
