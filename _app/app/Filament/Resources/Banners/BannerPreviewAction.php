<?php

declare(strict_types=1);

namespace App\Filament\Resources\Banners;

use App\Filament\PanelIds;
use App\Models\Banner;
use App\Services\Localization\Locales;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Illuminate\Support\Facades\Auth;

/**
 * One link per language that has a saved text; each opens the authorised preview in a new tab (BQ-03).
 */
final class BannerPreviewAction
{
    public static function make(): ActionGroup
    {
        $links = app(Locales::class)->active()->map(static fn ($locale): Action => Action::make('preview_'.$locale->code)
            ->label((string) $locale->name)
            ->visible(static fn (Banner $record): bool => $record->translations->contains('locale', $locale->code) && (bool) Auth::user()?->can('view', $record))
            ->url(static fn (Banner $record): string => route('filament.'.PanelIds::ADMIN.'.banners.preview', ['publicId' => $record->public_id, 'locale' => $locale->code]), shouldOpenInNewTab: true))->values()->all();

        return ActionGroup::make($links)->label(__('order_ops.content.preview'))->button()->color('gray');
    }
}
