<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Province;
use App\Models\SeoMetadata;
use App\Settings\GeneralSettings;
use App\Settings\ServiceSettings;
use App\ValueObjects\SeoTarget;

/**
 * The lines of llms.txt between the title and the sections: the one-paragraph `>` summary (brand slogan or the home page's
 * description, and the provinces that get measurement and installation while those services run) and the contact lines (AI-11, AI-25).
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

    /**
     * What the shop is (the brand slogan, else the home page's description from the SEO panel) and, while the shop's own teams
     * measure or install, the provinces they visit.
     */
    public function summary(string $locale): string
    {
        $slogan = trim((string) preg_replace('/\s+/u', ' ', (string) ($this->general->brand_slogan[$locale] ?? '')));
        $about = $slogan !== '' ? $slogan : $this->homeDescription($locale);

        return implode(' ', array_filter([$about, $this->serviceArea($locale) ?? ''], static fn (string $part): bool => $part !== ''));
    }

    /**
     * The provinces the shop's own teams visit, as one sentence; null while measurement and installation are both switched off or
     * no province is set, so no text promises a visit the shop does not make.
     */
    public function serviceArea(string $locale): ?string
    {
        if (! $this->services->installation_enabled && ! $this->services->measurement_enabled) {
            return null;
        }

        $provinces = Province::query()
            ->whereIn('official_code', Province::officialCodes($this->services->service_provinces))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name')
            ->all();

        return $provinces === [] ? null : (string) __('llms.service_area', ['provinces' => implode(', ', $provinces)], $locale);
    }

    private function homeDescription(string $locale): string
    {
        $target = SeoTarget::route(SeoTarget::ROUTE_HOME);
        $text = SeoMetadata::query()->where($target->column, $target->value)->where('locale', $locale)->value('meta_description');

        return is_string($text) ? trim((string) preg_replace('/\s+/u', ' ', $text)) : '';
    }
}
