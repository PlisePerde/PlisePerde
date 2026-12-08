@props(['people', 'label' => null, 'max' => 3, 'size' => 'md'])

@php
    $shown = array_slice($people, 0, $max);
    $hidden = count($people) - count($shown);
@endphp

{{-- Several avatars overlapped in a row (design-system.md §8); what does not fit is counted as +N. --}}
<div role="group" aria-label="{{ $label ?? __('overlays.avatar.group') }}" {{ $attributes->class('flex max-w-full flex-wrap gap-y-1 -space-x-2 rtl:space-x-reverse') }} data-avatar-group>
    @foreach ($shown as $person)
        <x-store.avatar :name="$person['name']" :src="$person['src'] ?? null" :status="$person['status'] ?? null" :size="$size" class="ring-2 ring-surface" />
    @endforeach
    @if ($hidden > 0)
        <x-store.avatar name="" :overflow="$hidden" :size="$size" class="ring-2 ring-surface" />
    @endif
</div>
