<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Media\ResponsiveImage;
use App\Services\Content\CatalogPages;
use App\Services\Content\LiveFacts;
use App\Services\Identity\DealerCode;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\CalculatorCatalog;
use App\Services\Regions\DealerNetwork;
use App\Services\Reviews\RatingAverage;
use App\Services\Seo\MarkdownEscape;
use App\Settings\GeneralSettings;

/**
 * The lists and notes a content page draws below its own text: the cards of a hub (usage areas, comparisons, systems, brands …),
 * the places around a service region, the other pages of a group (AI-04, ADR-0788: what the page shows, the mirror carries).
 * The page controller's view data is the one source, so the page and its mirror cannot drift apart.
 */
final class PageListings
{
    public function __construct(private GeneralSettings $general, private CalculatorCatalog $calculator, private ShopClock $clock, private CatalogPages $catalogs) {}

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
            $allProducts = is_string($region['allProductsPath'] ?? null) ? [['name' => $trans('store.service_regions.all_products'), 'path' => $region['allProductsPath']]] : [];
            $sections[] = $this->section($trans('store.service_regions.products', ['place' => (string) ($region['place'] ?? '')]), [...(array) ($region['products'] ?? []), ...$allProducts]);
            $sections[] = $this->section($trans('store.service_regions.children.'.($region['level'] ?? 'country')), (array) ($region['children'] ?? []));
            $sections[] = $this->section($trans('store.service_regions.neighbours'), (array) ($region['neighbours'] ?? []));
            $sections[] = $this->section($trans('store.service_regions.siblings'), (array) ($region['siblings'] ?? []));
            $sections[] = $this->section($trans('store.service_regions.parent'), is_array($region['parent'] ?? null) ? [$region['parent']] : []);
        }

        $sections[] = $this->section($trans('store.systems.heading'), (array) ($view['systems'] ?? []));
        $sections[] = $this->section($trans('store.comparisons.heading'), (array) ($view['comparisons'] ?? []));
        $sections[] = $this->section($trans('store.catalogs.heading'), (array) ($view['catalogCards'] ?? []));
        $sections[] = $this->catalogueFiles((array) ($view['catalogCards'] ?? []), $locale, $addressOf);

        if (is_array($view['catalog']['book'] ?? null)) {
            array_push($sections, ...$this->catalogueBook($view['catalog']['book'], $locale, $addressOf));
        }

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

        // The dealership page's board (spec 108): the home country's provinces with their plate codes, then Europe, the main markets
        // first with their zone and currency or the note that terms are set on application, then the five stops to a dealer price.
        $network = is_array($view['dealerNetwork'] ?? null) ? $view['dealerNetwork'] : null;

        if ($network !== null) {
            $lines = [];

            if ($network['home'] !== null && $network['provinces'] !== []) {
                $lines[] = '**'.MarkdownEscape::inline($network['home']['name']).'** ('.$trans('store.corporate.dealer.provinces', ['count' => count($network['provinces'])]).' · '.$network['home']['currency_code'].'): '
                    .MarkdownEscape::inline(implode(', ', array_map(static fn (array $province): string => $province['code'].' '.$province['name'], $network['provinces'])));
            }

            $europe = array_map(static fn (array $country): string => $country['name'].' ('.($country['zone'] !== null ? $country['zone'].' · '.$country['currency_code'] : $trans('store.corporate.dealer.terms')).')', $network['featured']);
            $europe = [...$europe, ...array_map(static fn (array $country): string => $country['zone'] !== null ? $country['name'] : $country['name'].' ('.$trans('store.corporate.dealer.terms').')', $network['others'])];

            if ($europe !== []) {
                $lines[] = '**'.MarkdownEscape::inline($trans('store.corporate.dealer.europe_title')).'** ('.$trans('store.corporate.dealer.europe_count', ['count' => count($network['featured']) + count($network['others'])]).'): '.MarkdownEscape::inline(implode(', ', $europe));
            }

            $sections[] = $this->section((string) ($view['dealerNetworkTitle'] ?? ''), [], [$trans('store.corporate.dealer.network_intro'), ...$lines]);
        }

        if (($corporate['dealer'] ?? false) === true) {
            $code = app(DealerCode::class)->format(1);
            $stops = array_map(static fn (string $step, int $index): string => ($index + 1).'. **'.MarkdownEscape::inline($trans('store.corporate.dealer.steps.'.$step.'.title')).':** '.MarkdownEscape::inline($trans('store.corporate.dealer.steps.'.$step.'.text', ['code' => $code])), DealerNetwork::APPLICATION_STEPS, array_keys(DealerNetwork::APPLICATION_STEPS));
            $sections[] = $this->section($trans('store.corporate.dealer.track_title'), [], [$trans('store.corporate.dealer.track_intro'), implode("\n", $stops)]);
        }

        if (($corporate['dealer'] ?? false) === true) {
            $sections[] = $this->section($trans('store.corporate.dealer.title'), [], [$trans('store.corporate.dealer.text'), $trans('mirror_pages.dealer_form_on_page')]);
        }

        // The About page (ADR-0854): the live figures, the company's data sheet, each written promise with its legal text, and the visit.
        $about = is_array($view['about'] ?? null) ? $view['about'] : null;

        if ($about !== null) {
            $line = static fn (string $label, string $value): string => '- '.MarkdownEscape::inline($label).': '.MarkdownEscape::inline($value);
            $sections[] = $this->section($trans('about_page.figures_title'), [], [implode("\n", array_map(static fn (array $figure): string => $line($figure['label'], $figure['value']), $about['figures']))]);
            $sections[] = $this->section($trans('about_page.sheet_title'), [], [implode("\n", array_map(static fn (array $row): string => $line($row['label'], implode(', ', $row['lines'])), $about['sheet']))]);
            $sections[] = $this->section($trans('about_page.promises_title'), [], [$trans('about_page.promises_intro'), implode("\n", array_map(fn (array $promise): string => '- **'.MarkdownEscape::inline($promise['title']).':** '.MarkdownEscape::inline($promise['text']).' ['.MarkdownEscape::inline($promise['label']).']('.$this->absolute($promise['url']).')', $about['promises']))]);
            $sections[] = $this->section($trans('about_page.visit_title'), [], [$trans('about_page.visit_text'), $line($trans('about_page.visit_address'), $about['visit']['address']), $line($trans('about_page.visit_hours'), implode('; ', array_map(static fn (array $day): string => $day['name'].' '.($day['hours'] === '' ? $trans('store.showroom.closed') : $day['hours']), $about['visit']['hours'])))]);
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

            if (is_array($info['receipt'] ?? null)) {
                array_push($sections, ...$this->receipt($info['receipt'], is_string($info['calculatorPath'] ?? null) ? $info['calculatorPath'] : null, $locale, $addressOf));
            }

            if (is_array($info['grid'] ?? null)) {
                $sections[] = $this->grid($info['grid'], (string) ($atlas['taxLabel'] ?? ''), $locale);
            }

            $showcase = is_array($info['showcase'] ?? null) ? $info['showcase'] : null;

            if ($showcase !== null) {
                array_push($sections, ...$this->showcase($showcase, $locale, $addressOf));
            }

            if (is_array($info['features'] ?? null)) {
                array_push($sections, ...$this->features($info['features'], $locale, $addressOf));
            }

            if (is_array($info['varietyAtlas'] ?? null)) {
                $sections[] = $this->varietyAtlas($info['varietyAtlas'], $locale, $addressOf);
            }

            if (is_array($info['colourChart'] ?? null)) {
                array_push($sections, ...$this->colourChart($info['colourChart'], $locale, $addressOf));
            }

            if (is_array($info['ledger'] ?? null)) {
                array_push($sections, ...$this->ledger($info['ledger'], $locale, $addressOf));
            }

            if (is_array($info['videos'] ?? null) && $info['videos'] !== []) {
                /** @var list<array<string, mixed>> $videos */
                $videos = $info['videos'];
                $sections[] = $this->videos($videos, $locale);
            }

            if (($info['calculator'] ?? false) === true) {
                array_push($sections, ...$this->calculator(is_array($info['examples'] ?? null) ? $info['examples'] : null, $locale, $addressOf));
            }

            $sections[] = $this->section($trans('store.info_pages.'.$info['key']), (array) $info['products']);
        }

        return array_values(array_filter($sections));
    }

    /**
     * The video page's videos (spec 110): each with its length, description, where it plays and its transcript, the featured one first.
     *
     * @param  list<array<string, mixed>>  $videos  VideoHall items
     * @return array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null
     */
    private function videos(array $videos, string $locale): ?array
    {
        $entries = [];

        foreach ($videos as $video) {
            $lines = ['### '.MarkdownEscape::inline((string) $video['title']).($video['time'] === null ? '' : ' · '.$video['time'])];

            if ($video['description'] !== null) {
                $lines[] = MarkdownEscape::inline((string) $video['description']);
            }

            $lines[] = '['.MarkdownEscape::inline((string) __('store.watch_video', [], $locale)).']('.$video['watch'].')';

            if ($video['transcript'] !== null) {
                $lines[] = '**'.MarkdownEscape::inline((string) __('media.transcript', [], $locale)).'**: '.MarkdownEscape::inline((string) $video['transcript']);
            }

            $entries[] = implode("\n\n", $lines);
        }

        return $this->section((string) __('video_page.list_title', [], $locale), [], $entries);
    }

    /**
     * The reviews page's ledger as its first screen shows it (spec 109, ADR-0847): where the reviews come from with their averages and
     * counts, the publication rules, then the newest reviews with their date, author, seal or source, rating, text, product and reply.
     *
     * @param  array<string, mixed>  $ledger  ReviewLedger::firstPage
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function ledger(array $ledger, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $scale = [];

        foreach (['products', 'store'] as $kind) {
            $measure = $ledger['scale'][$kind] ?? null;

            if (! is_array($measure)) {
                continue;
            }

            $facts = [$trans('shopping.rating.average', ['average' => RatingAverage::display($measure['average'], $locale)]), $trans('store.reviews.count', ['count' => $measure['count']])];

            if ($kind === 'products') {
                $facts[] = trans_choice('store.reviews_ledger.products_count', $measure['products'], ['count' => $measure['products']], $locale);
            } else {
                $facts[] = implode(', ', array_map(static fn (?string $source): string => $source === null ? $trans('store.reviews_ledger.verified_order') : $trans('store.store_reviews.source_'.$source), $measure['sources']));
            }

            $scale[] = '**'.MarkdownEscape::inline($trans('store.reviews_ledger.'.$kind.'_title')).'**: '.implode(' · ', $facts).'. '.$trans('store.reviews_ledger.'.$kind.'_note');
        }

        $rules = array_map(static fn (string $rule, int $index): string => ($index + 1).'. '.MarkdownEscape::inline($rule), (array) __('store.reviews_ledger.rules', [], $locale), array_keys((array) __('store.reviews_ledger.rules', [], $locale)));
        $entries = [$trans('store.reviews_ledger.ledger_intro').' '.$trans('store.reviews_ledger.order_note').'.'];

        foreach ((array) $ledger['entries'] as $entry) {
            $isProduct = $entry['kind'] === 'product';
            $mark = $isProduct || $entry['source'] === null ? $trans('store.reviews_ledger.verified_order') : $trans('store.store_reviews.source_'.$entry['source']);
            $lines = ['### '.MarkdownEscape::inline($trans('store.reviews_ledger.kind_'.$entry['kind']).' · '.$this->clock->displayDate($entry['date']).' · '.$entry['author'].' · '.$mark)];
            $lines[] = $trans('product_reviews.rating_of', ['rating' => $entry['rating']]).($entry['title'] === null ? '' : ': **'.MarkdownEscape::inline($entry['title']).'**');

            if ($entry['body'] !== null) {
                $lines[] = MarkdownEscape::inline($entry['body']);
            }

            if ($isProduct && $entry['product'] !== null) {
                $product = $entry['path'] === null ? MarkdownEscape::inline($entry['product']) : '['.MarkdownEscape::inline($entry['product']).']('.$addressOf($entry['path']).')';
                $lines[] = $trans('store.reviews_ledger.reviewed_product').': '.$product.($entry['choices'] === [] ? '' : ' ('.MarkdownEscape::inline(implode(' · ', $entry['choices'])).')');
            }

            if ($entry['reply'] !== null) {
                $lines[] = '> **'.MarkdownEscape::inline($trans('store.store_reviews.reply')).'**: '.MarkdownEscape::inline($entry['reply']);
            }

            $entries[] = implode("\n\n", $lines);
        }

        $entries[] = $trans('store.reviews_ledger.shown', ['shown' => count((array) $ledger['entries']), 'total' => $ledger['counts']['all']]);

        return [
            $this->section($trans('store.reviews_ledger.scale_title'), [], $scale),
            $this->section($trans('store.reviews_ledger.rules_title'), [], [implode("\n", $rules)]),
            $this->section($trans('store.reviews_ledger.ledger_title'), [], $entries),
        ];
    }

    /**
     * The features page's technical sheet as the page shows it (spec 105, ADR-0842): every part with its role, its values, its links and
     * its note, the date the records were last changed, then the production strip; every figure from the same records as the sheet.
     *
     * @param  array<string, mixed>  $sheet  FeatureSheet::for
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function features(array $sheet, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $text = [$trans('store.features_page.intro')];

        foreach ((array) $sheet['parts'] as $part) {
            $lines = ['**'.$part['number'].' · '.MarkdownEscape::inline($part['name']).'** — '.MarkdownEscape::inline($part['role'])];

            foreach ($part['rows'] as $row) {
                $lines[] = '- '.MarkdownEscape::inline($row['label']).': '.MarkdownEscape::inline($row['value']);
            }

            if ($part['swatches'] !== []) {
                $lines[] = '- '.implode(', ', array_map(static fn (array $swatch): string => MarkdownEscape::inline($swatch['name']), $part['swatches']));
            }

            foreach ($part['links'] as $link) {
                $lines[] = '- ['.MarkdownEscape::inline($link['name']).']('.$addressOf($link['url']).')';
            }

            if ($part['tags'] !== []) {
                $lines[] = '- '.implode(', ', array_map(static fn (string $tag): string => MarkdownEscape::inline($tag), $part['tags']));
            }

            $text[] = implode("\n", $lines).($part['note'] === null ? '' : "\n\n".MarkdownEscape::inline($part['note']));
        }

        if (is_array($sheet['updated'] ?? null)) {
            $text[] = $trans('store.features_page.read_from').' '.$sheet['updated']['date'];
        }

        $service = array_map(static fn (array $fact): string => '- **'.MarkdownEscape::inline($fact['label']).': '.MarkdownEscape::inline($fact['value']).'** — '.MarkdownEscape::inline($fact['note']), (array) $sheet['service']);

        return [
            $this->section($trans('store.features_page.title'), [], $text),
            $service === [] ? null : $this->section($trans('store.features_page.service.title'), [], [implode("\n", $service)]),
        ];
    }

    /**
     * The colours page's chart as the page shows it (spec 107, ADR-0845): every tone with its colours in the deck's order, then the
     * colour by model table with a link to the product of each model, then the profile colours.
     *
     * @param  array<string, mixed>  $chart  ColourChart::for
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function colourChart(array $chart, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $cell = static fn (string $text): string => str_replace('|', '\\|', MarkdownEscape::inline($text));
        $deck = [$trans('store.colours_page.intro')];

        foreach ((array) $chart['tones'] as $tone) {
            $deck[] = '**'.MarkdownEscape::inline($tone['name']).'**: '.implode(', ', array_map(static fn (array $shade): string => $shade['number'].' '.MarkdownEscape::inline($shade['name']).' ('.$shade['hex'].')', $tone['shades']));
        }

        $columns = array_map(static fn (array $column): string => '['.str_replace('|', '\\|', MarkdownEscape::inline($column['name'])).']('.$addressOf($column['url']).')', (array) $chart['columns']);
        $table = ['| '.implode(' | ', [$cell($trans('store.colours_page.colour_column')), ...$columns]).' |', '|'.str_repeat(' --- |', count($columns) + 1)];

        foreach ((array) $chart['tones'] as $tone) {
            foreach ($tone['shades'] as $shade) {
                $table[] = '| '.implode(' | ', [$shade['number'].' '.$cell($shade['name']), ...array_map(static fn (?array $product): string => $product === null ? '—' : '['.str_replace('|', '\\|', MarkdownEscape::inline($product['name'])).']('.$addressOf($product['url']).')', $shade['cells'])]).' |';
            }
        }

        $profiles = array_map(static fn (array $profile): string => MarkdownEscape::inline($profile['name']).' ('.$profile['hex'].')', (array) $chart['profiles']);

        $links = array_map(static fn (array $catalog): string => '['.MarkdownEscape::inline($catalog['name']).']('.$addressOf($catalog['path']).')', $this->catalogs->cards($locale));

        if ($links !== []) {
            $deck[] = $trans('catalogue.from_colours').implode(', ', $links);
        }

        return [
            $this->section($trans('store.colours_page.title'), [], $deck),
            $this->section($trans('store.colours_page.matrix_title'), [], [$trans('store.colours_page.matrix_intro'), implode("\n", $table)]),
            $profiles === [] ? null : $this->section($trans('store.colours_page.profiles_title'), [], [$trans('store.colours_page.profiles_intro'), implode(', ', $profiles)]),
        ];
    }

    /**
     * The varieties page's atlas as the page shows it (spec 106, ADR-0843): every axis with its letter, its question and its count,
     * then every variety as a link to the page that owns it (the usage axis by group) and the page the axis ends at.
     *
     * @param  array<string, mixed>  $atlas  VarietyAtlas::for
     * @param  \Closure(string): string  $addressOf
     * @return array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null
     */
    private function varietyAtlas(array $atlas, string $locale, \Closure $addressOf): ?array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $link = static fn (array $leaf): string => '['.MarkdownEscape::inline($leaf['name']).']('.$addressOf($leaf['url']).')';
        $text = [$trans('store.varieties_page.intro')];

        foreach ((array) $atlas['axes'] as $axis) {
            $lines = ['**'.$axis['letter'].' · '.MarkdownEscape::inline($axis['name']).'** — '.MarkdownEscape::inline($axis['question']).' ('.$axis['count'].' '.trans_choice('store.varieties_page.variety_word', $axis['count'], [], $locale).')'];

            foreach ($axis['leaves'] as $leaf) {
                $lines[] = '- '.$link($leaf);
            }

            foreach ($axis['groups'] as $group) {
                $lines[] = '- '.MarkdownEscape::inline($group['name']).': '.implode(', ', array_map($link, $group['leaves']));
            }

            if (is_array($axis['owner'])) {
                $lines[] = '- → '.$link($axis['owner']);
            }

            $text[] = implode("\n", $lines);
        }

        return $this->section($trans('store.varieties_page.title'), [], $text);
    }

    /**
     * The price calculator page as it reads without its tool (spec 104, ADR-0841): every model the workbench offers with its price per
     * square metre, the formula worked through one window and the example table, each figure from the pricing engine the cart uses.
     *
     * @param  array<string, mixed>|null  $examples  InfoPages::calculatorExamples
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function calculator(?array $examples, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $cell = static fn (string $text): string => str_replace('|', '\\|', MarkdownEscape::inline($text));
        $models = array_map(static fn (array $model): string => '- ['.MarkdownEscape::inline($model['name']).']('.$addressOf($model['url']).'): '.MarkdownEscape::inline($trans('store.calculator_page.per_square_metre', ['price' => $model['price']])), $this->calculator->models($locale));
        $sections = [$this->section($trans('store.calculator_page.workbench_title'), [], array_values(array_filter([$trans('store.calculator_page.workbench_intro'), implode("\n", $models)], static fn (string $text): bool => $text !== '')))];
        $worked = $examples === null || ! is_array($examples['worked'] ?? null) ? null : $examples['worked']['window'];

        if ($examples === null || ! is_array($worked)) {
            return $sections;
        }

        $facts = app(LiveFacts::class);
        $steps = [
            [$trans('store.calculator_page.formula_size'), $worked['entered'], $trans('store.calculator_page.formula_size_note')],
            [$trans('store.calculator_page.formula_billed'), $worked['billed'], $trans('store.calculator_page.formula_billed_note', ['step' => $facts->fill('{size_step}', $locale)])],
            [$trans('store.calculator_page.formula_area'), $worked['area'], $trans('store.calculator_page.formula_area_note', ['area' => $facts->fill('{flat_area}', $locale)])],
            [$trans('store.calculator_page.formula_rate'), $worked['squareMetre'], $trans('store.calculator_page.formula_rate_note')],
            [$trans('store.prices_page.net'), $worked['net'], $trans('store.calculator_page.formula_net_note')],
            [$trans('store.calculator_page.formula_gross'), $worked['gross'], $worked['tax'] === null ? '' : $trans('store.calculator_page.formula_gross_note', ['tax' => $worked['tax']])],
        ];
        $formula = array_map(static fn (array $step, int $index): string => ($index + 1).'. **'.MarkdownEscape::inline($step[0]).': '.MarkdownEscape::inline((string) $step[1]).'**'.($step[2] === '' ? '' : ' — '.MarkdownEscape::inline($step[2])), $steps, array_keys($steps));
        $sections[] = $this->section($trans('store.calculator_page.formula_title'), [], [$trans('store.calculator_page.formula_intro', ['model' => $examples['model'], 'size' => $worked['entered']]), implode("\n", $formula)]);

        $columns = [$trans('store.calculator_page.formula_size'), $trans('store.calculator_page.formula_billed'), $trans('store.calculator_page.formula_area'), $trans('store.calculator_page.examples_sum'), $trans('store.calculator_page.formula_gross')];
        $table = ['| '.implode(' | ', array_map($cell, $columns)).' |', '|'.str_repeat(' --- |', count($columns))];

        foreach ((array) $examples['rows'] as $row) {
            $window = $row['window'];
            $table[] = '| '.implode(' | ', array_map($cell, [$window['entered'], $window['billed'], $window['area'], $window['baseRule'].' = '.$window['base'], $window['gross']])).' |';
        }

        $sections[] = $this->section($trans('store.calculator_page.examples_title', ['year' => $facts->fill('{year}', $locale)]), [], [$trans('store.calculator_page.examples_intro', ['model' => $examples['model']]), implode("\n", $table), $trans('store.calculator_page.examples_note')]);

        return $sections;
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
            $this->unlisted(trim(($tax === '' ? '' : $tax.' · ').__('store.price_map.note', [], $locale))),
        ], static fn (string $text): bool => $text !== ''));
    }

    /**
     * The prices page's price receipt as the page shows it (spec 103, ADR-0840): the sample window's sizes, every line with its rule and
     * amount, the totals with VAT and the shipping rule; then what each other choice would add to the same window.
     *
     * @param  array<string, mixed>  $receipt  PriceReceipt::for
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function receipt(array $receipt, ?string $calculatorPath, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $cell = static fn (string $text): string => str_replace('|', '\\|', MarkdownEscape::inline($text));
        $table = ['| '.$cell($trans('store.prices_page.receipt_eyebrow')).' | |', '| --- | --- |'];
        $table[] = '| '.$cell($trans('store.prices_page.model_line').' ('.$receipt['baseRule'].')').' | '.$cell((string) $receipt['base']).' |';

        foreach ((array) $receipt['options'] as $line) {
            $table[] = '| '.$cell($line['group'].': '.$line['name'].($line['rule'] === '' ? '' : ' ('.$line['rule'].')')).' | '.$cell((string) $line['amount']).' |';
        }

        $hasTax = $receipt['tax'] !== null;
        $table[] = '| '.$cell($trans($hasTax ? 'store.prices_page.net' : 'store.prices_page.total')).' | '.$cell((string) $receipt['net']).' |';

        if ($hasTax) {
            $table[] = '| '.$cell($trans('store.prices_page.tax')).' | '.$cell((string) $receipt['tax']).' |';
            $table[] = '| **'.$cell($trans('store.prices_page.gross')).'** | **'.$cell((string) $receipt['gross']).'** |';
        }

        $effects = [];

        foreach ((array) $receipt['effects'] as $group) {
            $values = $group['values'] === []
                ? [trans_choice('store.prices_page.free_group', (int) $group['freeCount'], ['count' => $group['freeCount']], $locale)]
                : array_map(static fn (array $value): string => $value['name'].': '.($value['free'] ? $trans('store.prices_page.free') : '+ '.$value['amount'].' ('.$value['rule'].')'), $group['values']);
            $effects[] = '**'.MarkdownEscape::inline((string) $group['name']).'**'."\n".implode("\n", array_map(static fn (string $value): string => '- '.MarkdownEscape::inline($value), $values));
        }

        return [
            $this->section($trans('store.prices_page.receipt_title'), [], array_values(array_filter([
                $trans('store.prices_page.receipt_intro', ['size' => $receipt['entered'], 'model' => '['.$receipt['product'].']('.$addressOf((string) $receipt['url']).')']),
                implode(' · ', [$trans('store.prices_page.entered').': '.$receipt['entered'], $trans('store.prices_page.billed').': '.$receipt['billed'], $trans('store.prices_page.area').': '.$receipt['area']]),
                implode("\n", $table),
                $receipt['threshold'] === null ? '' : $trans('store.prices_page.shipping').': '.($receipt['shippingFree'] ? $trans('store.prices_page.shipping_free') : $trans('store.prices_page.shipping_threshold', ['amount' => $receipt['threshold']])),
                $calculatorPath === null ? '' : '['.MarkdownEscape::inline($trans('store.prices_page.calculate')).']('.$addressOf($calculatorPath).')',
            ], static fn (string $text): bool => $text !== ''))),
            $effects === [] ? null : $this->section($trans('store.prices_page.effects_title'), [], [$trans('store.prices_page.effects_intro', ['size' => $receipt['billed']]), ...$effects]),
        ];
    }

    /**
     * The prices page's width × height grid as the page shows it (spec 103): heights down, widths across, the price with VAT beside
     * each price while the zone shows prices without it, and the flat-price sizes marked.
     *
     * @param  array<string, mixed>  $grid  PriceGrid::for
     * @return array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null
     */
    private function grid(array $grid, string $tax, string $locale): ?array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $cell = static fn (string $text): string => str_replace('|', '\\|', MarkdownEscape::inline($text));
        $sizes = app(SizeFormatter::class);
        /** @var list<int> $widths */
        $widths = (array) $grid['widths'];
        $table = [
            '| '.$cell($trans('store.prices_page.grid_height').' ↓ / '.$trans('store.prices_page.grid_width').' →').' | '.implode(' | ', array_map(static fn (int $width): string => $sizes->centimetres($width * 10, $locale), $widths)).' |',
            '|'.str_repeat(' --- |', count($widths) + 1),
        ];

        foreach ((array) $grid['heights'] as $height) {
            $table[] = '| '.$sizes->centimetres((int) $height * 10, $locale).' | '.implode(' | ', array_map(static function (int $width) use ($grid, $height, $cell, $trans): string {
                $price = $grid['cells'][$height][$width] ?? null;

                if (! is_array($price)) {
                    return '—';
                }

                $text = $cell((string) $price['price']).($price['gross'] === null ? '' : ' ('.$cell($trans('store.prices_page.grid_gross', ['amount' => $price['gross']])).')');

                return $price['flat'] ? $text.' *' : $text;
            }, $widths)).' |';
        }

        return $this->section($trans('store.prices_page.grid_title', ['year' => app(LiveFacts::class)->fill('{year}', $locale)]), [], [
            $trans('store.prices_page.grid_intro', ['model' => $grid['product'], 'area' => $grid['flatArea']]),
            implode("\n", $table),
            '\\* '.$trans('store.prices_page.grid_legend_flat', ['area' => $grid['flatArea']]),
            $this->unlisted(trim(($tax === '' ? '' : $tax.' · ').$trans('store.prices_page.grid_note'))),
        ]);
    }

    /**
     * The models page as the page shows it (spec 102, ADR-0839): every model family with its facts, a buyer's words and the way to
     * its products, then the table that sets the families side by side, with the tax note and the date of the last price change.
     *
     * @param  array<string, mixed>  $showcase  ModelShowcase::for
     * @param  \Closure(string): string  $addressOf
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function showcase(array $showcase, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __($key, $replace, $locale);
        $cell = static fn (string $text): string => str_replace('|', '\\|', MarkdownEscape::inline($text));
        /** @var list<array<string, mixed>> $families */
        $families = array_values((array) ($showcase['families'] ?? []));
        $sections = [];
        $table = [
            '| '.implode(' | ', array_map($cell, [$trans('store.models_page.col_model'), $trans('store.models_page.col_price'), $trans('store.models_page.col_products'), $trans('store.models_page.col_colours'), $trans('store.models_page.col_largest'), $trans('store.models_page.col_rating')])).' |',
            '|'.str_repeat(' --- |', 6),
        ];

        foreach ($families as $family) {
            $name = (string) $family['name'];
            $reviews = (int) $family['reviews'];
            $rating = $family['rating'] === null ? '—' : (string) $family['rating'];
            $facts = array_filter([
                $trans('store.models_page.fact_price').': '.$family['price'],
                $trans('store.models_page.fact_products').': '.$family['productCount'],
                (int) $family['colours'] > 0 ? $trans('store.models_page.fact_colours').': '.$family['colours'] : null,
                $trans('store.models_page.fact_largest').': '.$family['largest'],
                $reviews > 0 ? $trans('store.models_page.fact_rating').': '.$rating.' ('.trans_choice('store.models_page.reviews', $reviews, ['count' => $reviews], $locale).')' : null,
            ]);
            $quote = is_array($family['quote'] ?? null) ? $family['quote'] : null;

            $sections[] = $this->section($name, [], array_values(array_filter([
                trim((string) $family['description']),
                implode(' · ', array_map(static fn (string $fact): string => MarkdownEscape::inline($fact), $facts)),
                $quote === null ? '' : '> “'.MarkdownEscape::inline((string) $quote['body']).'”'."\n> — ".MarkdownEscape::inline($quote['author'].', '.$quote['product']),
                '['.MarkdownEscape::inline($trans('store.models_page.explore')).']('.$addressOf((string) $family['url']).')',
            ], static fn (string $text): bool => $text !== '')));

            $table[] = '| ['.$cell($name).']('.$addressOf((string) $family['url']).') | '.implode(' | ', array_map($cell, [
                (string) $family['price'], (string) $family['productCount'], (int) $family['colours'] > 0 ? (string) $family['colours'] : '—', (string) $family['largest'], $reviews > 0 ? $rating.' ('.$reviews.')' : '—',
            ])).' |';
        }

        $updated = is_array($showcase['updated'] ?? null) ? (string) $showcase['updated']['date'] : null;
        $tax = (string) ($showcase['taxLabel'] ?? '');

        $sections[] = $families === [] ? null : $this->section($trans('store.models_page.compare_title'), [], array_values(array_filter([
            $trans('store.models_page.compare_intro'),
            implode("\n", $table),
            $this->unlisted(trim(($tax === '' ? '' : $tax.' · ').$trans('store.price_map.note'))),
            $updated === null ? '' : $trans('store.price_map.list_updated', ['date' => $updated]),
        ], static fn (string $text): bool => $text !== '')));

        return $sections;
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
     * A fabric catalogue (spec 112): what it holds and its PDF, then every series with its sizes, its sample set and its numbered fabrics.
     *
     * @param  array<string, mixed>  $book
     * @param  \Closure  $addressOf  turns an address of the site into the one printed in the mirror
     * @return list<array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null>
     */
    private function catalogueBook(array $book, string $locale, \Closure $addressOf): array
    {
        $trans = static fn (string $key, array $replace = []): string => (string) __('catalogue.'.$key, $replace, $locale);
        $link = static fn (string $name, string $path): string => '['.MarkdownEscape::inline($name).']('.$addressOf($path).')';
        $counts = implode(', ', [
            trans_choice('catalogue.fabric_count', $book['fabricCount'], ['count' => $book['fabricCount']], $locale),
            trans_choice('catalogue.series_count', count($book['series']), ['count' => count($book['series'])], $locale),
            $trans('largest').': '.$book['largest'],
        ]);
        $sections = [$this->section($trans('fabrics_title'), [], [
            $counts,
            $link($trans('pdf_action'), $book['pdfPath']).' ('.$trans('pdf_note', ['count' => $book['fabricCount']]).')',
            ...($book['updated'] === null ? [] : [$trans('updated', ['date' => $book['updated']['date']])]),
        ])];

        foreach ($book['series'] as $series) {
            $fabrics = array_map(static fn (array $fabric): string => '- '.$fabric['number'].' '.MarkdownEscape::inline($fabric['name']), $series['fabrics']);
            $sections[] = $this->section($series['name'], [], array_values(array_filter([
                $series['line'] === null ? null : MarkdownEscape::inline($series['line']),
                $trans('width', ['range' => $series['width']]).', '.$trans('height', ['range' => $series['height']]),
                implode("\n", $fabrics),
                $series['samplePath'] === null ? null : $link($trans('series_samples'), $series['samplePath']),
            ])));
        }

        return $sections;
    }

    /**
     * The PDF of every catalogue on the hub.
     *
     * @param  array<int|string, mixed>  $cards
     * @return array{heading: string, text: list<string>, items: list<array{name: string, path: string, summary: string}>}|null
     */
    private function catalogueFiles(array $cards, string $locale, \Closure $addressOf): ?array
    {
        $files = array_map(static fn (array $card): string => '- ['.MarkdownEscape::inline((string) $card['name']).' (PDF)]('.$addressOf((string) $card['pdfPath']).'): '.trans_choice('catalogue.fabric_count', $card['fabricCount'], ['count' => $card['fabricCount']], $locale),
            array_values(array_filter($cards, static fn (mixed $card): bool => is_array($card) && is_string($card['pdfPath'] ?? null))));

        return $files === [] ? null : $this->section((string) __('catalogue.files_title', [], $locale), [], [implode("\n", $files)]);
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
     * A line that starts with the tax label (`+ KDV`) would open a Markdown list; the sign is escaped so the line stays a sentence.
     */
    private function unlisted(string $line): string
    {
        return (string) preg_replace('/^([+*-]) /u', '\\\\$1 ', $line);
    }

    /**
     * A file address as the site serves it: the stored address may be a bare path (/media/…), and a mirror is read away from the site.
     */
    private function absolute(string $url): string
    {
        return str_starts_with($url, '/') ? rtrim($this->general->site_url, '/').$url : $url;
    }
}
