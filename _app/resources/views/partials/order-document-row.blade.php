{{-- One paper of the order as a download line: what it is, the file type at the end; the whole line is the button. --}}
<li class="min-w-0 border-b border-border">
    <x-store.button variant="ghost" class="w-full justify-start gap-3 px-1 text-start" wire:click="{{ $action }}">
        <x-store.icon name="document-arrow-down" class="text-text-muted" />
        <span class="type-item-title min-w-0 flex-1 wrap-anywhere">{{ $label }}</span>
        <span class="type-caption shrink-0">PDF</span>
    </x-store.button>
</li>
