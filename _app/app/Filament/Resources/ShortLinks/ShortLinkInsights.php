<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinks;

use App\Models\Slug;
use App\Services\Documents\Qr;
use App\Services\Localization\ShopClock;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\ShortLinks;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The QR code of a short link for printed matter and its clicks day by day (BY-04).
 */
final class ShortLinkInsights
{
    public static function qr(): Action
    {
        return Action::make('qr')->label(__('content_followups.short_link.qr'))->color('gray')
            ->authorize(static fn (Slug $record): bool => (bool) Auth::user()?->can('view', $record))
            ->modalDescription(static fn (Slug $record): string => self::address($record))
            ->modalSubmitActionLabel(__('content_followups.short_link.qr_download'))
            ->schema([
                ImageEntry::make('code')->hiddenLabel()->imageSize(240)->alignCenter()
                    ->state(static fn (Slug $record): string => app(Qr::class)->dataUri(self::address($record))),
            ])
            ->action(static function (Slug $record): StreamedResponse {
                abort_unless((bool) Auth::user()?->can('view', $record), 403);
                $svg = app(Qr::class)->svg(self::address($record));

                return response()->streamDownload(static function () use ($svg): void {
                    echo $svg;
                }, 'qr-'.$record->slug.'.svg', ['Content-Type' => 'image/svg+xml']);
            });
    }

    public static function clicks(): Action
    {
        return Action::make('dailyClicks')->label(__('content_followups.short_link.daily'))->color('gray')
            ->authorize(static fn (Slug $record): bool => (bool) Auth::user()?->can('view', $record))
            ->modalDescription(static fn (Slug $record): string => (string) __('content_followups.short_link.daily_total', ['days' => self::days(), 'count' => array_sum(app(ShortLinks::class)->dailyClicks($record, self::days()))]))
            ->modalSubmitAction(false)
            ->schema([
                TextEntry::make('per_day')->label(__('content_followups.short_link.per_day'))->listWithLineBreaks()
                    ->state(static fn (Slug $record): array => self::lines($record)),
            ]);
    }

    /**
     * @return list<string>
     */
    private static function lines(Slug $record): array
    {
        $lines = [];

        foreach (app(ShortLinks::class)->dailyClicks($record, self::days()) as $date => $clicks) {
            $lines[] = app(ShopClock::class)->longDate($date.' 12:00:00').': '.$clicks;
        }

        return $lines;
    }

    private static function days(): int
    {
        return config()->integer('urls.short_link_stats_days');
    }

    private static function address(Slug $record): string
    {
        return app(ContentUrl::class)->absolute($record->slug, $record->locale);
    }
}
