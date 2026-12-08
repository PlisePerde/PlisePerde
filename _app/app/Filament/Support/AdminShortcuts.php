<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Routing\ContentUrl;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;

use function Filament\Support\original_request;

/**
 * Menu links that no screen registers itself: the way to the own profile and back to the shop.
 */
final class AdminShortcuts
{
    public function profile(): NavigationItem
    {
        return NavigationItem::make((string) __('order_ops.shortcuts.profile'))
            ->icon(Heroicon::OutlinedUserCircle)
            ->url((string) filament()->getProfileUrl())
            ->isActiveWhen(static fn (): bool => original_request()->routeIs('filament.admin.auth.profile'));
    }

    public function backToShop(): NavigationItem
    {
        return NavigationItem::make((string) __('customer.account.back_to_store'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->url(app(ContentUrl::class)->home());
    }
}
