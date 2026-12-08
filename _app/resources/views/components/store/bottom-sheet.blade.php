@props(['name', 'title', 'side' => null])

{{-- A panel that rises from the bottom. side is accepted and ignored until the next major version: a side panel is x-store.drawer. --}}
<x-store.dialog :name="$name" :title="$title" variant="sheet" {{ $attributes }}>{{ $slot }}</x-store.dialog>
