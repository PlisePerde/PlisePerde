<div x-data x-on:header-flyout-shown.window="if ($event.detail === 'account' && ! $wire.loaded) $wire.load()" data-account-menu>
    @if ($user === null)
        <x-store.account-links />
    @elseif (! $loaded)
        <p class="header-flyout-loading" role="status"><x-store.spinner />{{ __('store_header.loading') }}</p>
    @else
        <p class="type-card-title border-b border-border p-card-compact wrap-anywhere">{{ __('store_header.account.greeting', ['name' => $user->name]) }}</p>
        @if ($member)
            <nav aria-label="{{ __('store_header.account.label') }}">
                @foreach ($groups as $group)
                    <div class="border-b border-border py-1" wire:key="account-group-{{ $loop->index }}">
                        @if ($group['label'] !== null)
                            <p class="type-eyebrow px-card-compact pt-2">{{ $group['label'] }}</p>
                        @endif
                        <ul role="list">
                            @foreach ($group['items'] as $item)
                                <li>
                                    <x-store.link :href="$item['url']" class="header-flyout-entry">
                                        @if ($item['icon'] !== null)
                                            <x-store.icon :name="$item['icon']" />
                                        @endif
                                        <span class="min-w-0 flex-1 wrap-anywhere">{{ $item['label'] }}</span>
                                        @if ($item['badge'] !== null)
                                            <span class="type-caption tabular-nums">{{ $item['badge'] }}</span>
                                        @endif
                                    </x-store.link>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        @endif
        <form method="post" action="{{ \App\Services\Routing\SiteUrl::relative(app(\App\Services\Routing\CustomerPanelPaths::class)->signOut()) }}" class="p-card-compact" data-account-sign-out>
            @csrf
            <x-store.button type="submit" variant="secondary" class="w-full"><x-store.icon name="arrow-right-start-on-rectangle" />{{ __('store_header.account.sign_out') }}</x-store.button>
        </form>
    @endif
</div>
