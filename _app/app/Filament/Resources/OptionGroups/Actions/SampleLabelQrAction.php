<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups\Actions;

use App\Models\Option;
use App\Models\OptionGroup;
use App\Services\Documents\Qr;
use App\Services\Store\SampleLabelAddress;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The QR code a fabric sample label carries, as an SVG file that prints sharp at any size (G-04). It only reads.
 */
final class SampleLabelQrAction
{
    /**
     * @param  \Closure(): OptionGroup  $group
     */
    public static function make(\Closure $group): Action
    {
        return Action::make('sampleLabelQr')->label(__('wizard_details.sample_qr'))->icon(Heroicon::OutlinedQrCode)->color('gray')
            ->visible(static fn (): bool => $group()->code_key === OptionGroup::FABRIC_CODE)
            ->action(static function (Option $record) use ($group): StreamedResponse {
                abort_unless((bool) Auth::user()?->can('view', $group()), 403);
                $svg = app(Qr::class)->svg(app(SampleLabelAddress::class)->for($record));

                return response()->streamDownload(static function () use ($svg): void {
                    echo $svg;
                }, 'sample-'.$record->value_key.'.svg', ['Content-Type' => 'image/svg+xml']);
            });
    }
}
