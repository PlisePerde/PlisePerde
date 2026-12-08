@props(['title', 'description' => null, 'level' => 2])

{{-- The earlier name of the empty state: a quiet x-store.state-panel without an icon. The slot holds the actions. --}}
<x-store.state-panel variant="empty" :title="$title" :message="$description ?? ''" :icon="false" :level="$level" :quiet="true" {{ $attributes }} data-empty-state>
    @if (! $slot->isEmpty())
        <x-slot:primary>{{ $slot }}</x-slot:primary>
    @endif
</x-store.state-panel>
