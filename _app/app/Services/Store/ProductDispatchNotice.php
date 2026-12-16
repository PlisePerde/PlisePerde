<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use App\Services\Localization\ShopClock;
use App\Services\Production\DeliveryDateEstimator;
use App\Services\Production\ProductionOutlook;
use App\Settings\ContactSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * The line of the product page that says when an order placed today is handed to the carrier, by the shop's own clock, and how
 * busy the workshop is that day. Goods on the shelf go tomorrow; a made-to-measure product goes once its own production time and the
 * packing are over, the same day the delivery range starts from, so the two lines never disagree. A day the shop is closed (its opening hours hold no time for the weekday) moves it to the next open day.
 * The dot follows the production plan of that day.
 */
final readonly class ProductDispatchNotice
{
    public const string LOW = 'low';

    public const string BUSY = 'busy';

    public const string OVERLOADED = 'overloaded';

    public function __construct(private ShopClock $clock, private ProductionOutlook $outlook, private ContactSettings $contact, private DeliveryDateEstimator $delivery) {}

    /**
     * @return array{date: string, state: string}
     */
    public function forLocale(string $locale, ?Product $product = null): array
    {
        $produced = $product !== null && $product->type->requiresDimensions() ? $this->delivery->handOverDay((int) $product->production_lead_days) : null;
        $tomorrow = $produced?->setTimezone($this->clock->now()->getTimezone())->startOfDay() ?? $this->handOverDay();

        return [
            // Non-breaking spaces keep "15 December Tuesday" on one line.
            'date' => str_replace(' ', "\u{00A0}", $tomorrow->settings(['locale' => $locale])->isoFormat('D MMMM dddd')),
            'state' => $this->state($tomorrow->toDateString()),
        ];
    }

    /**
     * Seconds until the page drawn now is out of date: the turn of the shop's day or the next look at the production plan.
     */
    public function secondsUntilChange(): int
    {
        $now = $this->clock->now();
        $midnight = (int) $now->diffInSeconds($now->addDay()->startOfDay(), true);

        return max(1, min($midnight, config()->integer('production.dispatch_notice.cache_seconds')));
    }

    private function handOverDay(): CarbonImmutable
    {
        $day = $this->clock->now()->addDay()->startOfDay();

        // At most a week is looked at, so a shop with no opening hours at all still gets tomorrow.
        for ($tries = 0; $tries < 7 && ! $this->isOpen($day); $tries++) {
            $day = $day->addDay();
        }

        return $this->isOpen($day) ? $day : $this->clock->now()->addDay()->startOfDay();
    }

    private function isOpen(CarbonImmutable $day): bool
    {
        $weekday = Str::lower($day->settings(['locale' => 'en'])->isoFormat('ddd'));

        return ! empty($this->contact->opening_hours[$weekday]);
    }

    private function state(string $date): string
    {
        $plan = $this->outlook->days(config()->integer('production.schedule_days'))[$date] ?? null;

        return match (true) {
            $plan === null => self::LOW,
            $plan['state'] === 'over' || $plan['late'] > 0 => self::OVERLOADED,
            $plan['state'] === 'full' || $plan['state'] === 'closed' || $plan['used_percent'] >= config()->integer('production.dispatch_notice.busy_percent') => self::BUSY,
            default => self::LOW,
        };
    }
}
