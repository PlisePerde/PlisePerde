@props(['name', 'title', 'side' => null])

<x-store.dialog :name="$name" :title="$title" :variant="$side !== null ? 'drawer-'.$side : 'modal'" {{ $attributes }}>{{ $slot }}</x-store.dialog>
