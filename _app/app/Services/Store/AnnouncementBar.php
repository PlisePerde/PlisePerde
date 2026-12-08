<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Routing\ShortLinks;
use App\Settings\AppearanceSettings;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;

/**
 * The announcement bar of the storefront (CJ-03): shown while it is switched on, has a text in the language and the moment is
 * inside its period on the shop's clock. The token `{free_shipping_threshold}` in the text is the free-shipping threshold of the
 * shipping settings, so the promise on every page cannot drift from the amount the cart really uses.
 */
final readonly class AnnouncementBar
{
    public const string THRESHOLD_TOKEN = FreeShippingToken::TOKEN;

    public function __construct(private AppearanceSettings $appearance, private GeneralSettings $general, private ShortLinks $links, private FreeShippingToken $freeShipping) {}

    /**
     * @return array{text: string, url: string|null}|null
     */
    public function current(string $locale): ?array
    {
        $text = trim($this->appearance->announcement_text[$locale] ?? '');

        if (! $this->appearance->announcement_enabled || $text === '') {
            return null;
        }

        $now = CarbonImmutable::now();
        $starts = $this->moment($this->appearance->announcement_starts_at);
        $ends = $this->moment($this->appearance->announcement_ends_at);

        if ($starts?->greaterThan($now) === true || $ends?->lessThanOrEqualTo($now) === true) {
            return null;
        }

        $path = trim($this->appearance->announcement_link[$locale] ?? '');

        return ['text' => $this->freeShipping->fill($text, $locale) ?? $text, 'url' => $path !== '' && $this->links->isSitePath($path) ? $path : null];
    }

    /**
     * How long a stored page stays right: the seconds until the bar next appears or disappears, null when it will not change.
     */
    public function secondsUntilChange(): ?int
    {
        if (! $this->appearance->announcement_enabled) {
            return null;
        }

        $now = CarbonImmutable::now();
        $ahead = [];

        foreach ([$this->appearance->announcement_starts_at, $this->appearance->announcement_ends_at] as $value) {
            $moment = $this->moment($value);

            if ($moment?->greaterThan($now) === true) {
                $ahead[] = max(1, $moment->getTimestamp() - $now->getTimestamp());
            }
        }

        return $ahead === [] ? null : min($ahead);
    }

    private function moment(?string $value): ?CarbonImmutable
    {
        return $value === null || $value === '' ? null : CarbonImmutable::parse($value, $this->general->timezone);
    }
}
