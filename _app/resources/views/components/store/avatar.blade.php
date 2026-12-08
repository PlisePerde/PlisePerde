@props(['name', 'src' => null, 'size' => 'md', 'status' => null, 'overflow' => null])

@php
    $sizes = [
        'xs' => ['box' => 'size-6 text-xs', 'dot' => 'size-2', 'pixels' => 24],
        'sm' => ['box' => 'size-8 text-xs', 'dot' => 'size-2.5', 'pixels' => 32],
        'md' => ['box' => 'size-10 text-sm', 'dot' => 'size-3', 'pixels' => 40],
        'lg' => ['box' => 'size-14 text-sm', 'dot' => 'size-3.5', 'pixels' => 56],
        'xl' => ['box' => 'size-20 text-xl', 'dot' => 'size-4', 'pixels' => 80],
    ];
    $dots = ['online' => 'bg-success', 'away' => 'bg-warning', 'busy' => 'bg-danger', 'offline' => 'bg-text-subtle'];
    $chosen = $sizes[$size] ?? $sizes['md'];
    $initials = $overflow !== null ? '+'.$overflow : app(\App\Services\Security\InitialsAvatar::class)->initials($name);
    $description = $overflow !== null ? __('overlays.avatar.more', ['count' => $overflow]) : $name.($status !== null ? ', '.__('overlays.avatar.status.'.$status) : '');
@endphp

{{-- A person or an account as a small square (design-system.md §8): the picture, or the initials set by the Turkish-safe text helper when there is none or it fails to load. The status is in the spoken name as well as the dot. --}}
<span role="img" aria-label="{{ $description }}" {{ $attributes->class(['relative inline-flex shrink-0', $chosen['box']]) }} data-avatar="{{ $size }}" @if ($src !== null) x-data="storeAvatar" @endif>
    <span aria-hidden="true" class="type-eyebrow inline-flex size-full items-center justify-center overflow-hidden border border-border-subtle bg-surface-sunken text-text-body">{{ $initials }}</span>
    @if ($src !== null)
        <img src="{{ $src }}" alt="" width="{{ $chosen['pixels'] }}" height="{{ $chosen['pixels'] }}" loading="lazy" decoding="async" x-show="! failed" x-on:error="fail" class="absolute inset-0 size-full border border-border-subtle object-cover">
    @endif
    @if ($status !== null)
        <span aria-hidden="true" class="absolute bottom-0 end-0 border-2 border-surface {{ $chosen['dot'] }} {{ $dots[$status] ?? $dots['offline'] }}"></span>
    @endif
</span>
