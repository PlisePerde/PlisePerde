<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones;

use App\Enums\PriceVatDisplay;
use App\Models\Zone;
use App\Services\Regions\ShopVatDisplay;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * "How are prices listed?" for the whole shop (admin-regions-tax-fx.md §8). Whoever may change a zone may do it here.
 */
final class ShopVatDisplayAction
{
    public static function make(): Action
    {
        $may = static fn (): bool => (bool) Auth::user()?->can('update', new Zone);

        return Action::make('changeVatDisplay')->label(__('order_ops.vat_display.change'))->color('gray')->visible($may)
            ->requiresConfirmation()->modalDescription(__('order_ops.vat_display.change_help'))
            ->schema([Radio::make('display')->label(__('order_ops.vat_display.label'))->options(PriceVatDisplay::options())->required()])
            ->action(static function (array $data) use ($may): void {
                abort_unless($may(), 403);
                app(ShopVatDisplay::class)->set(PriceVatDisplay::from((string) $data['display']));
                Notification::make()->success()->title(__('order_ops.vat_display.saved'))->send();
            });
    }
}
