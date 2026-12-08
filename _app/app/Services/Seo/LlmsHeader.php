<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Province;
use App\Settings\GeneralSettings;
use App\Settings\ServiceSettings;

/**
 * The lines of llms.txt between the title and the sections: the one-paragraph `>` summary (brand slogan and the provinces
 * that get measurement and installation) and the contact lines (AI-11, AI-25).
 */
final readonly class LlmsHeader
{
    public function __construct(private GeneralSettings $general, private ServiceSettings $services, private BusinessInfo $business) {}

    /**
     * @return list<string> the summary line and the contact lines, each block followed by a blank line
     */
    public function lines(string $locale): array
    {
        $lines = [];
        $summary = $this->summary($locale);

        if ($summary !== '') {
            $lines = [...$lines, '> '.$summary, ''];
        }

        $contact = $this->business->lines($locale);
        unset($contact[(string) __('llms.fields.name', [], $locale)]);
        $joined = [];

        foreach ($contact as $label => $value) {
            $joined[] = $label.': '.$value;
        }

        return [...$lines, __('llms.contact', [], $locale).': '.implode(' · ', $joined), ''];
    }

    private function summary(string $locale): string
    {
        $slogan = $this->general->brand_slogan[$locale] ?? '';
        $parts = [trim((string) preg_replace('/\s+/u', ' ', $slogan))];
        $provinces = Province::query()
            ->whereIn('official_code', Province::officialCodes($this->services->service_provinces))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->all();

        if ($provinces !== []) {
            $parts[] = __('llms.service_area', ['provinces' => implode(', ', $provinces)], $locale);
        }

        return implode(' ', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }
}
