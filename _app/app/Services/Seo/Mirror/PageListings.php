<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Media\ResponsiveImage;
use App\Services\Seo\MarkdownEscape;
use App\Settings\GeneralSettings;

/**
 * The lists and notes a content page draws below its own text: the cards of a hub (usage areas, comparisons, systems, brands …),
 * the places around a service region, the other pages of a group (AI-04, ADR-0788: what the page shows, the mirror carries).
 * The page controller's view data is the one source, so the page and its mirror cannot drift apart.
 */
final class PageListings
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @param  array<string, mixed>  $view  the page view data (PageController::viewData)
     * @param  \Closure(string): string  $addressOf  the mirror's address for a site path
     */
    public function markdown(array $view, string $locale, \Closure $addressOf): string
    {
        $parts = [];

        foreach ($this->sections($view, $locale, $addressOf) as $section) {
            $lines = ['## '.MarkdownEscape::inline($section['heading'])];

            foreach ($section['text'] as $text) {
                $lines[] = '';
                $lines[] = $text;
            }

            if ($section['items'] !== []) {
                $lines[] = '';

                foreach ($section['items'] as $item) {
                    $lines[] = '- ['.MarkdownEscape::inline($item['name']).']('.$addressOf($item['path']).')'.($item['summary'] === '' ? '' : ': '.$item['summary']);
                }
            }

            $parts[] = implode("\n", $lines);
        }

        return implode("\n\n", $parts);
    }

    /**
     * @param  array<string, mixed>  $view
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}>
     */
    private function sections(array $view, string $locale, \Closure $addressOf): array
    {
        /** @var list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null> $sections */
        $sections = [];
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);

        $region = is_array($view['region'] ?? null) ? $view['region'] : null;

        if ($region !== null && isset($region['mode'])) {
            $text = [$trans('store.service_regions.status.'.$region['mode'].'.body')];

            if ($region['mode'] !== 'mixed') {
                $text[] = $trans('store.service_regions.delivery', ['days' => $region['days']]);
            }

            $sections[] = $this->section($trans('store.service_regions.status.'.$region['mode'].'.title', ['place' => (string) ($region['place'] ?? '')]), [], $text);
        }

        $offering = is_array($view['offering'] ?? null) ? $view['offering'] : null;

        if ($offering !== null) {
            $sections[] = $this->section((string) $offering['facts']['title'], [], array_values(array_map(strval(...), $offering['facts']['lines'])));
            // The sample page's catalogue, set by set with the fabrics a sample can be asked for (ADR-0831, ADR-0832).
            $samples = (array) ($offering['samples'] ?? []);
            $sections[] = $samples === [] ? null : $this->section($trans('samples.title'), $samples, [$trans('samples.intro')]);
        }

        $regionHub = is_array($view['regionHub'] ?? null) ? $view['regionHub'] : null;

        if ($regionHub !== null) {
            $sections[] = $this->section($trans('store.service_regions.start_heading'), $regionHub['roots']);
            $sections[] = $this->section($trans('store.service_regions.visited_heading'), $regionHub['visited']);
            $sections[] = $this->section($trans('store.service_regions.provinces_heading'), (array) ($regionHub['provinces'] ?? []));

            foreach ((array) ($regionHub['districts'] ?? []) as $group) {
                $sections[] = $this->section($trans('store.service_regions.districts_heading', ['province' => (string) $group['province']]), (array) $group['places']);
            }
        }

        if ($region !== null) {
            $allProducts = is_string($region['allProductsPath'] ?? null) ? [['name' => $trans('shopping.section.view_all'), 'path' => $region['allProductsPath']]] : [];
            $sections[] = $this->section($trans('store.service_regions.products', ['place' => (string) ($region['place'] ?? '')]), [...(array) ($region['products'] ?? []), ...$allProducts]);
            $sections[] = $this->section($trans('store.service_regions.children.'.($region['level'] ?? 'country')), (array) ($region['children'] ?? []));
            $sections[] = $this->section($trans('store.service_regions.siblings'), (array) ($region['siblings'] ?? []));
            $sections[] = $this->section($trans('store.service_regions.parent'), is_array($region['parent'] ?? null) ? [$region['parent']] : []);
        }

        $sections[] = $this->section($trans('store.systems.heading'), (array) ($view['systems'] ?? []));
        $sections[] = $this->section($trans('store.comparisons.heading'), (array) ($view['comparisons'] ?? []));
        $sections[] = $this->section($trans('store.catalogs.heading'), (array) ($view['catalogCards'] ?? []));
        $sections[] = $this->section($trans('store.mountings.heading'), (array) ($view['mountingCards'] ?? []));
        $sections[] = $this->section($trans('store.brands.heading'), (array) ($view['brandCards'] ?? []));
        $sections[] = $this->section($trans('store.corporate.heading'), (array) ($view['corporateCards'] ?? []));
        $corporate = is_array($view['corporate'] ?? null) ? $view['corporate'] : null;

        // The bank page's slips (spec 098 §4): the bank, the IBAN as it is typed, the holder and the currency, the same values the page copies.
        $accounts = array_map(static fn (array $account): string => implode("\n", [
            '- '.MarkdownEscape::inline((string) $account['bank_name']),
            '  - '.MarkdownEscape::inline($trans('store.corporate.bank.iban')).': '.$account['iban'],
            '  - '.MarkdownEscape::inline($trans('store.corporate.bank.holder')).': '.MarkdownEscape::inline((string) $account['account_holder']),
            '  - '.MarkdownEscape::inline($trans('store.corporate.bank.currency')).': '.$account['currency_code'],
        ]), (array) ($corporate['accounts'] ?? []));
        $sections[] = $accounts === [] ? null : $this->section($trans('store.corporate.bank.heading'), [], [implode("\n", $accounts)]);

        // The dealership page's network (spec 098 §5): every zone with its currency and the countries a dealer may apply from.
        $regions = array_map(static fn (array $region): string => '- '.MarkdownEscape::inline($region['name']).' ('.$region['currency_code'].'): '
            .MarkdownEscape::inline(implode(', ', array_column($region['countries'], 'name'))), (array) ($view['dealerRegions'] ?? []));
        $sections[] = $regions === [] ? null : $this->section($trans('store.corporate.dealer.network_title'), [], [$trans('store.corporate.dealer.network_intro'), implode("\n", $regions)]);

        if (($corporate['dealer'] ?? false) === true) {
            $sections[] = $this->section($trans('store.corporate.dealer.title'), [], [$trans('store.corporate.dealer.text'), $trans('mirror_pages.dealer_form_on_page')]);
        }

        // The gallery page's photo groups (spec 095): each group under its name with its count, every photo with its alt text and address.
        foreach ((array) ($view['galleryGroups'] ?? []) as $group) {
            $photos = array_map(fn (ResponsiveImage $image): string => '- !['.MarkdownEscape::inline($image->alt !== '' ? $image->alt : (string) $group['name']).']('.$this->absolute($image->url).')', $group['pictures']);
            $sections[] = $this->section((string) $group['name'], [], [trans_choice('store.corporate.gallery.count', (int) $group['count'], ['count' => $group['count']], $locale), implode("\n", $photos)]);
        }

        // The References page's logo walls (spec 098): each group under its name with its count, every brand with its country.
        foreach ((array) ($view['referenceGroups'] ?? []) as $group) {
            $brands = array_map(static fn (array $logo): string => '- '.MarkdownEscape::inline($logo['note'] === null ? $logo['name'] : $logo['name'].' ('.$logo['note'].')'), $group['logos']);
            $sections[] = $this->section((string) $group['name'], [], [trans_choice('store.corporate.references.count', (int) $group['count'], ['count' => $group['count']], $locale), implode("\n", $brands)]);
        }

        $sections[] = $this->section($trans('store.service_offerings.heading'), (array) ($view['offeringCards'] ?? []));

        foreach ((array) ($view['usageCatalogue'] ?? []) as $group) {
            $sections[] = $this->section((string) $group['name'], (array) $group['links'], [(string) $group['introduction']]);
        }

        $others = [
            ['offering', 'store.service_offerings.others'],
            ['mounting', 'store.mountings.others'],
            ['catalog', 'store.catalogs.others'],
        ];

        foreach ($others as [$key, $heading]) {
            $sections[] = $this->section($trans($heading), (array) ($view[$key]['others'] ?? []));
        }

        $usage = is_array($view['usageArea'] ?? null) ? $view['usageArea'] : null;

        if ($usage !== null) {
            $sections[] = $this->section($trans('store.usage_areas.others', ['group' => $usage['group']]), (array) $usage['others']);
        }

        $info = is_array($view['info'] ?? null) ? $view['info'] : null;

        if ($info !== null) {
            $atlas = is_array($info['atlas'] ?? null) ? $info['atlas'] : null;

            if ($atlas !== null) {
                $sections[] = $this->section($trans('store.price_map.list_title'), [], $this->priceList($atlas, $locale, $addressOf));
            }

            $sections[] = $this->section($trans('store.info_pages.'.$info['key']), (array) $info['products']);
            $sections[] = $this->section($trans('store.info_pages.varieties'), (array) $info['varieties']);
        }

        return array_values(array_filter($sections));
    }

    /**
     * The prices page's price list as the page shows it (ADR-0826): the lowest prices, the table of every line at the ready-made sizes,
     * the date of the last price change and the tax note.
     *
     * @param  array<string, mixed>  $atlas  PriceListPage::for
     * @param  \Closure(string): string  $addressOf
     * @return list<string>
     */
    private function priceList(array $atlas, string $locale, \Closure $addressOf): array
    {
        /** @var list<array{name: string, url: string, prices: list<string>}> $rows */
        $rows = (array) ($atlas['plainRows'] ?? []);

        if ($rows === []) {
            return [];
        }

        $cell = static fn (string $text): string => str_replace('|', '\\|', MarkdownEscape::inline($text));
        $columns = array_values(array_map(static fn (mixed $label): string => (string) $label, (array) ($atlas['columns'] ?? [])));
        $table = ['| '.implode(' | ', array_map($cell, $columns)).' |', '|'.str_repeat(' --- |', count($columns))];

        foreach ($rows as $row) {
            $table[] = '| ['.$cell($row['name']).']('.$addressOf($row['url']).') | '.implode(' | ', array_map(static fn (string $price): string => $price === '' ? '—' : $cell($price), $row['prices'])).' |';
        }

        $updated = is_array($atlas['updated'] ?? null) ? (string) $atlas['updated']['date'] : null;
        $tax = (string) ($atlas['taxLabel'] ?? '');

        return array_values(array_filter([
            (string) ($atlas['intro'] ?? ''),
            implode("\n", $table),
            $updated === null ? '' : (string) __('store.price_map.list_updated', ['date' => $updated], $locale),
            trim(($tax === '' ? '' : $tax.' · ').__('store.price_map.note', [], $locale)),
        ], static fn (string $text): bool => $text !== ''));
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @param  list<string>  $text
     * @return array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null null when there is nothing to say under the heading
     */
    private function section(string $heading, array $items = [], array $text = []): ?array
    {
        $items = $this->items($items);

        return $items === [] && $text === [] ? null : ['heading' => $heading, 'text' => $text, 'items' => $items];
    }

    /**
     * Every list of the page shapes its entries a little differently (`title` or `name`, `path` or `url`).
     *
     * @param  array<int|string, mixed>  $items
     * @return list<array{name: string, path: string, summary: string}>
     */
    private function items(array $items): array
    {
        $normal = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = (string) ($item['title'] ?? $item['name'] ?? '');
            $path = (string) ($item['path'] ?? $item['url'] ?? '');

            if ($name !== '' && $path !== '') {
                $normal[] = ['name' => $name, 'path' => (string) (parse_url($path, PHP_URL_PATH) ?: $path), 'summary' => trim((string) preg_replace('/\s+/u', ' ', (string) ($item['summary'] ?? '')))];
            }
        }

        return $normal;
    }

    /**
     * A file address as the site serves it: the stored address may be a bare path (/media/…), and a mirror is read away from the site.
     */
    private function absolute(string $url): string
    {
        return str_starts_with($url, '/') ? rtrim($this->general->site_url, '/').$url : $url;
    }
}
