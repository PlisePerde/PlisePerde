<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\CorporatePageKey;
use App\Services\Content\CorporatePages;
use App\Services\Content\LiveFacts;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;

/**
 * The about section of the home page (ADR-0853): the brand's words of the block and the facts beside them, every one read
 * from the settings of the shop (founding year, address, hours, telephone), so the section never states a fact a second time.
 */
final readonly class HomeAbout
{
    public function __construct(private GeneralSettings $general, private ContactSettings $contact, private ShopLocation $location, private OpeningHoursText $hours, private CorporatePages $corporate, private LiveFacts $facts, private BrandAge $age) {}

    /**
     * @param  array<string, mixed>  $block
     * @return array{subtitle: string|null, since: int|null, years: int|null, paragraphs: list<string>, facts: list<array{key: string, label: string, lines: list<string>, href: string|null}>, link: array{url: string, label: string}|null}|null
     */
    public function resolve(array $block, string $locale): ?array
    {
        $paragraphs = array_values(array_filter(array_map(trim(...), preg_split('/\R{2,}/u', $this->facts->fill((string) ($block['text'] ?? ''), $locale)) ?: [])));

        if ($paragraphs === []) {
            return null;
        }

        $facts = [];

        if ($this->general->founding_year !== null) {
            $facts[] = $this->fact('founded', [(string) $this->general->founding_year], $locale);
        }

        if ($this->location->address() !== '') {
            $facts[] = $this->fact('place', [$this->location->address()], $locale, $this->location->mapShareUrl() ?: null);
        }

        $lines = $this->hours->lines($locale);

        if ($lines !== []) {
            $facts[] = $this->fact('hours', $lines, $locale);
        }

        if (trim($this->contact->phone_display) !== '') {
            $facts[] = $this->fact('phone', [$this->contact->phone_display], $locale, 'tel:'.$this->contact->phone_e164);
        }

        $about = $this->corporate->link(CorporatePageKey::About, $locale);

        return ['subtitle' => filled($block['subtitle'] ?? null) ? (string) $block['subtitle'] : null, 'since' => $this->age->since(), 'years' => $this->age->years(), 'paragraphs' => $paragraphs, 'facts' => $facts, 'link' => $about === null ? null : ['url' => (string) $about['url'], 'label' => (string) __('home_content.blocks.about_link', [], $locale)]];
    }

    /**
     * @param  list<string>  $lines
     * @return array{key: string, label: string, lines: list<string>, href: string|null}
     */
    private function fact(string $key, array $lines, string $locale, ?string $href = null): array
    {
        return ['key' => $key, 'label' => (string) __('home_content.blocks.about_'.$key, [], $locale), 'lines' => $lines, 'href' => $href];
    }
}
