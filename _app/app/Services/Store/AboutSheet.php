<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\User;
use App\Services\Content\AuthorPages;
use App\Services\Content\InfoPages;
use App\Services\Content\LiveFacts;
use App\Services\Legal\LegalPages;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Routing\StorePages;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;

/**
 * The About page's facts (ADR-0854): the founding year, the live figures of the catalogue, the shop's data sheet, the written promises
 * with their legal texts, the author of the guides and the visit details. Every value is read from the settings, the catalogue
 * or the legal documents when the page is built, so the page never states a fact a second time; the words around them are in lang.
 */
final readonly class AboutSheet
{
    /** Legal document code => the key of its one-sentence promise in `about_page.promises`. */
    private const array PROMISES = [
        'measurement_info' => 'measure',
        'delivery_policy' => 'delivery',
        'return_policy' => 'return',
        'warranty_policy' => 'warranty',
        'privacy_policy' => 'privacy',
        'imprint' => 'seller',
    ];

    public function __construct(
        private GeneralSettings $general,
        private ContactSettings $contact,
        private ShopLocation $location,
        private OpeningHoursText $hours,
        private LiveFacts $facts,
        private LegalPages $legal,
        private AuthorPages $authors,
        private StorePages $pages,
        private HomeContent $home,
        private InfoPages $infoPages,
        private WhatsAppChatLink $chat,
        private BrandAge $age,
    ) {}

    /**
     * @return array{
     *     since: int|null,
     *     years: int|null,
     *     figures: list<array{label: string, value: string}>,
     *     sheet: list<array{label: string, lines: list<string>, href: string|null}>,
     *     promises: list<array{title: string, text: string, url: string, label: string}>,
     *     reviews: array<string, mixed>|null,
     *     models: string|null,
     *     visit: array{address: string, hours: list<array{key: string, name: string, hours: string}>, appointment: string|null, whatsapp: string|null, directions: string}
     * }
     */
    public function for(string $locale): array
    {
        return [
            'since' => $this->age->since(),
            'years' => $this->age->years(),
            'figures' => $this->figures($locale),
            'sheet' => $this->sheet($locale),
            'promises' => $this->promises($locale),
            'reviews' => $this->home->defaultReviews($locale),
            'models' => $this->infoPages->modelsPath($locale),
            'visit' => $this->visit($locale),
        ];
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function figures(string $locale): array
    {
        $values = explode('|', $this->facts->fill('{model_count}|{colour_count}|{service_province_count}|{review_count}', $locale));

        return array_map(
            static fn (string $key, string $value): array => ['label' => (string) __('about_page.figures.'.$key, [], $locale), 'value' => $value],
            ['models', 'colours', 'provinces', 'reviews'],
            $values,
        );
    }

    /**
     * @return list<array{label: string, lines: list<string>, href: string|null}>
     */
    private function sheet(string $locale): array
    {
        $rows = [['brand', [$this->general->brand_name], null]];

        if (trim((string) $this->general->owner_legal_name) !== '') {
            $rows[] = ['company', [(string) $this->general->owner_legal_name], null];
        }

        if ($this->general->founding_year !== null) {
            $rows[] = ['founded', [(string) $this->general->founding_year], null];
        }

        $author = $this->author($locale);

        if ($author !== null) {
            $rows[] = ['author', [$author['name']], $author['url']];
        }

        $rows[] = ['phone', [$this->contact->phone_display], 'tel:'.$this->contact->phone_e164];
        $rows[] = ['email', [$this->contact->email], 'mailto:'.$this->contact->email];
        $rows[] = ['address', [$this->location->address()], trim($this->contact->maps_url) === '' ? null : $this->contact->maps_url];

        return array_values(array_map(
            static fn (array $row): array => ['label' => (string) __('about_page.sheet.'.$row[0], [], $locale), 'lines' => $row[1], 'href' => $row[2]],
            array_filter($rows, static fn (array $row): bool => trim(implode('', $row[1])) !== ''),
        ));
    }

    /**
     * @return list<array{title: string, text: string, url: string, label: string}>
     */
    private function promises(string $locale): array
    {
        $promises = [];

        foreach (self::PROMISES as $code => $key) {
            $link = $this->legal->link($code, $locale);

            if ($link === null) {
                continue;
            }

            $promises[] = [
                'title' => (string) __('about_page.promises.'.$key.'.title', [], $locale),
                'text' => $this->facts->fill((string) __('about_page.promises.'.$key.'.text', [], $locale), $locale),
                'url' => $link['url'],
                'label' => $link['label'],
            ];
        }

        return $promises;
    }

    /**
     * @return array{name: string, url: string}|null
     */
    private function author(string $locale): ?array
    {
        $id = $this->authors->authorIds($locale)[0] ?? null;
        $user = $id === null ? null : User::query()->find($id);

        if (! $user instanceof User) {
            return null;
        }

        return ['name' => $user->name, 'url' => $this->authors->path($user, $locale)];
    }

    /**
     * @return array{address: string, hours: list<array{key: string, name: string, hours: string}>, appointment: string|null, whatsapp: string|null, directions: string}
     */
    private function visit(string $locale): array
    {
        return [
            'address' => $this->location->address(),
            'hours' => $this->hours->week($locale),
            'appointment' => $this->pages->url('appointment.request'),
            'whatsapp' => $this->contact->whatsapp_e164 === '' ? null : $this->chat->to($this->contact->whatsapp_e164),
            'directions' => $this->location->mapShareUrl(),
        ];
    }
}
