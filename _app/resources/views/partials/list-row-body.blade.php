@if ($icon !== null)
    <x-store.icon :name="$icon" class="text-text-muted" />
@endif
<span class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
    <span class="type-item-title wrap-anywhere">{{ $title }}</span>
    @if ($description !== null)
        <span class="type-caption wrap-anywhere">{{ $description }}</span>
    @endif
</span>
@if ($meta !== null)
    <span class="type-body max-w-1/2 min-w-0 wrap-anywhere text-end tabular-nums">{{ $meta }}</span>
@endif
