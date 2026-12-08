@props(['name', 'title', 'side' => null])

<x-store.dialog :name="$name" :title="$title" :variant="$side !== null ? 'drawer-'.$side : 'drawer-right'" {{ $attributes }}>{{ $slot }}</x-store.dialog>
