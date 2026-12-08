@php($accessibleName = $unread === 0 ? __('store_header.notifications.title') : trans_choice('store_header.notifications.unread_count', $unread, ['count' => $unread]))
<div class="flex" data-notification-bell="{{ $placement }}" @if ($badgeEnabled) data-unread-total="{{ $unread }}" @endif>
    @if ($signedIn)
        <div class="flex" wire:poll.{{ $poll }}s.visible x-data="notificationBell(@js($name))" x-on:header-flyout-shown.window="shown($event.detail)" x-on:modal-closed.window="windowClosed($event.detail)">
            <x-store.header-flyout :name="$name" :label="__('store_header.notifications.label')" :press-opens="true">
                <x-slot:trigger>
                    <x-store.icon-button class="relative" :label="$accessibleName" data-flyout-trigger aria-controls="header-flyout-{{ $name }}" aria-expanded="false" x-bind:aria-expanded="shown">
                        <x-store.icon name="bell" />
                        @if ($badge !== null)
                            <span aria-hidden="true" class="type-data absolute top-1 inset-e-0 bg-action-primary px-1 text-action-primary-fg" data-notification-count>{{ $badge }}</span>
                        @endif
                    </x-store.icon-button>
                </x-slot:trigger>
                @if (! $loaded)
                    <p class="header-flyout-loading" role="status"><x-store.spinner />{{ __('store_header.loading') }}</p>
                @else
                    <p class="type-card-title border-b border-border p-card-compact">{{ __('store_header.notifications.title') }}</p>
                    @if ($entries === [])
                        <p class="type-body p-card-compact" data-preview-empty>{{ __('store_header.notifications.empty') }}</p>
                    @else
                        <ul role="list" class="header-flyout-list">
                            @foreach ($entries as $entry)
                                <li wire:key="notification-{{ $entry->id }}">
                                    <x-store.button variant="link" class="header-flyout-notice" wire:click="open('{{ $entry->id }}')" data-notification data-unread="{{ $entry->unread ? 'true' : 'false' }}">
                                        <span class="header-flyout-notice-mark" aria-hidden="true"></span>
                                        <span class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                                            @if ($entry->unread)
                                                <span class="sr-only">{{ __('store_header.notifications.unread') }}</span>
                                            @endif
                                            <span @class(['type-body wrap-anywhere', 'text-text-strong' => $entry->unread, 'text-text-muted' => ! $entry->unread])>{{ $entry->title }}</span>
                                            @if ($entry->body !== null)
                                                <span class="type-caption wrap-anywhere">{{ $entry->body }}</span>
                                            @endif
                                            @if ($entry->createdAt !== null)
                                                <span class="type-caption">{{ app(\App\Services\Localization\ShopClock::class)->longDateTime($entry->createdAt) }}</span>
                                            @endif
                                        </span>
                                    </x-store.button>
                                </li>
                            @endforeach
                        </ul>
                        <div class="header-flyout-actions">
                            @if ($unread > 0)
                                <x-store.button variant="secondary" class="w-full" wire:click="markAllRead" data-notifications-read>{{ __('store_header.notifications.mark_all') }}</x-store.button>
                            @endif
                            <x-store.button variant="secondary" class="w-full" wire:click="clear" data-notifications-clear>{{ __('store_header.notifications.clear') }}</x-store.button>
                        </div>
                    @endif
                @endif
            </x-store.header-flyout>
        </div>
    @endif
</div>
