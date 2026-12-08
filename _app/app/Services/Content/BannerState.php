<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Banner;
use App\Services\Store\HomeCampaign;

/**
 * Where each language of a campaign stands: shown now, waiting behind another, planned, over or switched off (BQ-02).
 */
final class BannerState
{
    /** @var array<string, int|null> language => the id visitors see */
    private array $shown = [];

    public function __construct(private readonly HomeCampaign $campaign) {}

    /**
     * @return array<string, string> language => live|queued|scheduled|ended|off, for the languages marked ready
     */
    public function of(Banner $banner): array
    {
        $states = [];

        foreach ($banner->translations->where('is_ready', true)->sortBy('locale') as $translation) {
            $states[$translation->locale] = $this->state($banner, $translation->locale);
        }

        return $states;
    }

    private function state(Banner $banner, string $locale): string
    {
        $now = now();

        if (! $banner->is_active) {
            return 'off';
        }

        if ($banner->ends_at !== null && $now->greaterThanOrEqualTo($banner->ends_at)) {
            return 'ended';
        }

        if ($banner->starts_at !== null && $now->lessThan($banner->starts_at)) {
            return 'scheduled';
        }

        if (! array_key_exists($locale, $this->shown)) {
            $this->shown[$locale] = $this->campaign->selected($locale)?->id;
        }

        return $this->shown[$locale] === $banner->id ? 'live' : 'queued';
    }
}
