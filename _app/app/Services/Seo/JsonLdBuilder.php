<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Data\Media\ResponsiveImage;
use App\Data\Seo\HomeFacts;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Content\RichText;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\Schema\BrandNames;
use App\Services\Seo\Schema\MobileApplicationNode;
use App\Services\Seo\Schema\OrganizationNode;
use App\Services\Seo\Schema\ProductGroupNode;
use App\Services\Seo\Schema\ProductNode;
use App\Services\Seo\Schema\SchemaContext;
use App\Services\Seo\Schema\StoreNode;
use App\Settings\GeneralSettings;

/**
 * One JSON-LD @graph per page with the identifiers of structured-data.md §1, built from the same data the page shows (SD-04).
 * Every indexable page carries the organisation and the web site; its page node is `{url}#webpage` and every page but the home
 * page has a `{url}#breadcrumb`.
 *
 * @phpstan-type Crumb array{name: string, url: string}
 * @phpstan-type Question array{question: string, answer: string}
 */
final readonly class JsonLdBuilder
{
    /** The pages that state the full organisation card: the contact and About pages (the home page has its own graph). */
    private const array ORGANISATION_PAGE_TYPES = ['ContactPage', 'AboutPage'];

    public function __construct(
        private GeneralSettings $general,
        private ContentUrl $urls,
        private SchemaContext $context,
        private OrganizationNode $organization,
        private StoreNode $store,
        private ProductNode $products,
        private ProductGroupNode $families,
        private MobileApplicationNode $apps,
        private BrandNames $brandNames,
    ) {}

    /**
     * The visible breadcrumb of a page, home first and the page itself last (SD-28). The home address is built by the same
     * URL generator as the canonical and the sitemap, so it carries the language prefix.
     *
     * @param  list<Crumb>  $between  optional parents (a category) between the home page and the page
     * @return list<Crumb>
     */
    public function trail(string $locale, string $name, string $url, array $between = []): array
    {
        return [['name' => $this->general->brand_name, 'url' => $this->urls->absolute('', $locale)], ...$between, ['name' => $name, 'url' => $url]];
    }

    /**
     * A page whose only structured data of its own is its place in the site (a filtered, sorted or later category page).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @return array<string, mixed>
     */
    public function breadcrumbPage(string $url, string $locale, array $breadcrumbs): array
    {
        return $this->document($url, $locale, $breadcrumbs, []);
    }

    /**
     * A category or blog list: the breadcrumb and a `CollectionPage` whose `ItemList` holds this page's items in order; positions
     * continue across pages (SD-40, SD-41).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $items  the items the page lists, in page order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function category(string $name, ?string $description, string $url, string $locale, array $breadcrumbs, array $items, int $offset = 0, array $faq = []): array
    {
        $collection = $this->webPage('CollectionPage', $name, $url, $locale, $description);

        if ($items !== []) {
            $collection['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $offset + $index + 1, 'url' => $item['url'], 'name' => $item['name']],
                $items,
                array_keys($items),
            )];
        }

        return $this->document($url, $locale, $breadcrumbs, [$collection, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The systems hub: a `CollectionPage` whose `ItemList` and `hasPart` name every system page, so the hub and its parts
     * point at each other (spec 078).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $systems  the system pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function systemHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $systems, array $faq = []): array
    {
        $collection = $this->webPage('CollectionPage', $title, $url, $locale, $summary);
        $nodes = [$collection];

        if ($systems !== []) {
            $collection['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($systems), 'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => $item['url'], 'name' => $item['name']],
                $systems,
                array_keys($systems),
            )];
            $collection['hasPart'] = array_map(static fn (array $item): array => ['@id' => $item['url'].'#webpage'], $systems);
            $collection['about'] = ['@id' => $url.'#termset'];
            $nodes = [$collection, [
                '@type' => 'DefinedTermSet', '@id' => $url.'#termset', 'name' => $title, 'url' => $url, 'inLanguage' => $this->context->languageTag($locale),
                'hasDefinedTerm' => array_map(static fn (array $item): array => ['@id' => $item['url'].'#system'], $systems),
            ]];
        }

        return $this->document($url, $locale, $breadcrumbs, [...$nodes, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * One system page: a `WebPage` that is part of the site and of the systems hub, the system it is about as a `DefinedTerm` of the
     * hub's `DefinedTermSet` (so a search engine reads it as one named system of the set, not as any other page type), the made-to-measure
     * service of that system (no price or visit claim is made here), links to the other systems and its questions (spec 078).
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  list<Question>  $faq
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Crumb>  $siblings  the other systems of the hub
     * @return array<string, mixed>
     */
    public function system(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $faq = [], ?array $hub = null, ?string $serviceType = null, ?string $country = null, array $siblings = []): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);

        if ($hub !== null) {
            $page['isPartOf'] = [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        }

        if ($siblings !== []) {
            $page['relatedLink'] = array_map(static fn (array $item): string => $item['url'], $siblings);
        }

        $nodes = [];
        $term = ['@type' => 'DefinedTerm', '@id' => $url.'#system', 'name' => $title, 'url' => $url, 'inLanguage' => $this->context->languageTag($locale)];

        if ($summary !== null && $summary !== '') {
            $term['description'] = $summary;
        }

        if ($hub !== null) {
            $term['inDefinedTermSet'] = ['@id' => $hub['url'].'#termset'];
        }

        $page['about'] = ['@id' => $url.'#system'];
        $nodes[] = $term;

        if ($serviceType !== null && $country !== null) {
            $page['mainEntity'] = ['@id' => $url.'#service'];
            $service = [
                '@type' => 'Service', '@id' => $url.'#service', 'name' => $title, 'serviceType' => $serviceType, 'url' => $url,
                'inLanguage' => $this->context->languageTag($locale), 'provider' => ['@id' => $this->context->organizationId()],
                'areaServed' => ['@type' => 'Country', 'name' => $country], 'mainEntityOfPage' => ['@id' => $url.'#webpage'],
            ];

            if ($summary !== null && $summary !== '') {
                $service['description'] = $summary;
            }

            $nodes[] = $service;
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$nodes, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The comparisons hub: a `CollectionPage` whose `ItemList` and `hasPart` name every comparison page (spec 079).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array{name: string, url: string, image?: string}>  $comparisons  the comparison pages the hub lists, in order (a page may carry its card picture address as `image`)
     * @param  list<Question>  $faq
     * @param  string|null  $modified  when the hub text last changed (ISO 8601)
     * @param  string|null  $published  when the hub went live (ISO 8601)
     * @param  string|null  $image  the address of the hub's main picture; nothing is written until the hub has one
     * @return array<string, mixed>
     */
    public function comparisonHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $comparisons, array $faq = [], ?string $modified = null, ?string $published = null, ?string $image = null): array
    {
        $collection = $this->webPage('CollectionPage', $title, $url, $locale, $summary);

        if ($published !== null) {
            $collection['datePublished'] = $published;
        }

        if ($image !== null) {
            $collection['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $image];
        }

        if ($modified !== null) {
            $collection['dateModified'] = $modified;
        }

        if ($comparisons !== []) {
            $collection['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($comparisons), 'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => $item['url'], 'name' => $item['name']] + (isset($item['image']) ? ['image' => $item['image']] : []),
                $comparisons,
                array_keys($comparisons),
            )];
            $collection['hasPart'] = array_map(static fn (array $item): array => ['@id' => $item['url'].'#webpage'], $comparisons);
        }

        return $this->document($url, $locale, $breadcrumbs, [$collection, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * One comparison page: an `Article` that is part of the comparisons hub and says which two things it sets side by side
     * (`about`, the pleated blind and the other system), with its questions (spec 079).
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  list<Question>  $faq
     * @param  list<string>  $compared  the names of the two compared things
     * @param  array{name: string, url: string}|null  $hub
     * @param  string|null  $published  when the page went live (ISO 8601); the author and publisher are the shop
     * @param  string|null  $modified  when its text last changed (ISO 8601)
     * @return array<string, mixed>
     */
    public function comparison(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $faq = [], array $compared = [], ?array $hub = null, ?string $published = null, ?string $modified = null): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);
        $page['@type'] = ['WebPage', 'Article'];
        $page['headline'] = $title;
        $page['author'] = ['@id' => $this->context->organizationId()];
        $page['publisher'] = ['@id' => $this->context->organizationId()];

        foreach (['datePublished' => $published, 'dateModified' => $modified] as $property => $date) {
            if ($date !== null) {
                $page[$property] = $date;
            }
        }

        if ($compared !== []) {
            $page['about'] = array_map(static fn (string $name): array => ['@type' => 'Thing', 'name' => $name], $compared);
        }

        if ($hub !== null) {
            $page['isPartOf'] = [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The service regions hub: a `CollectionPage` whose `ItemList` names the places a visitor starts from (spec 080).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $places  the places the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function serviceRegionHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $places, array $faq = []): array
    {
        $document = $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $places, $faq);
        $document['@graph'][] = $this->absolute($this->store->toArray($this->urls->absolute('', $locale), $locale));

        return $document;
    }

    /**
     * One service region page (spec 080): the page, the place it is about and the service offered there. The place is an
     * `AdministrativeArea` in its country, with the places between them (a `Country` itself for the whole country page); the service names the shop as its
     * provider and the place as `areaServed`. `$serviceType` says what is honestly offered there: a visit and installation, or
     * delivery by cargo, so the markup never claims more than the page and the settings do.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the ancestors, the page
     * @param  list<Crumb>  $children  the regions this page leads to
     * @param  string|null  $country  the country the place lies in; null for the page of the country itself
     * @param  array{name: string, url: string}|null  $parent  the region this one is in, or the hub for a country or province page
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function serviceRegion(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $place, ?string $country, string $serviceType, ?array $parent, array $children = [], array $faq = []): array
    {
        $page = $this->webPage($children === [] ? 'WebPage' : 'CollectionPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = [['@id' => $this->context->websiteId($locale)]];

        if ($parent !== null) {
            $page['isPartOf'][] = ['@id' => $parent['url'].'#webpage'];
        }
        $page['about'] = ['@id' => $url.'#place'];
        $page['mainEntity'] = ['@id' => $url.'#service'];

        if ($children !== []) {
            $page['hasPart'] = array_map(static fn (array $item): array => ['@id' => $item['url'].'#webpage'], $children);
        }

        $area = ['@type' => $country === null ? 'Country' : 'AdministrativeArea', '@id' => $url.'#place', 'name' => $place];

        if ($country !== null) {
            $area = $this->placeWithin($area, $country, array_slice($breadcrumbs, 2, -1));
        }

        $service = [
            '@type' => 'Service', '@id' => $url.'#service', 'name' => $title, 'serviceType' => $serviceType, 'url' => $url,
            'inLanguage' => $this->context->languageTag($locale), 'provider' => ['@id' => $this->context->organizationId()],
            'areaServed' => ['@id' => $url.'#place'], 'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];

        if ($summary !== null && $summary !== '') {
            $service['description'] = $summary;
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, $area, $service, $this->store->toArray($this->urls->absolute('', $locale), $locale), ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * A place with the whole chain it lies in (a district in its side, the side in its province, the province in the country), so
     * a search engine reads every level from one page. The chain is the country and then the breadcrumb between the hub and the page,
     * outermost first; the country has no address here, because its page is not above the province pages (spec 111).
     *
     * @param  array<string, mixed>  $area
     * @param  list<Crumb>  $ancestors  the places above this one, outermost first
     * @return array<string, mixed>
     */
    private function placeWithin(array $area, string $country, array $ancestors): array
    {
        $within = ['@type' => 'Country', 'name' => $country];

        foreach ($ancestors as $ancestor) {
            $within = ['@type' => 'AdministrativeArea', 'name' => $ancestor['name'], 'url' => $ancestor['url'], 'containedInPlace' => $within];
        }

        return $area + ['containedInPlace' => $within];
    }

    /**
     * The usage areas hub (spec 081): a `CollectionPage` whose flat `ItemList` names every usage area page in the order of the
     * catalogue the visitor sees, and its questions.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $areas  the usage area pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function usageAreaHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $areas, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $areas, $faq);
    }

    /**
     * One usage area page (spec 081): a page of the hub and the service it is about. The service is the made-to-measure pleated
     * blind for this space, aimed at the audience of its group and offered across the country (`$country`), with the shop as its
     * provider; no price, visit or installation claim is made here (that depends on the region, see the service regions).
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Question>  $faq
     * @param  list<Crumb>  $siblings  the other pages of the same group
     * @return array<string, mixed>
     */
    public function usageArea(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $serviceType, string $group, string $country, ?array $hub, array $faq = [], array $siblings = []): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);

        if ($siblings !== []) {
            $page['relatedLink'] = array_map(static fn (array $item): string => $item['url'], $siblings);
        }

        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId($locale)]] : [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = ['@id' => $url.'#service'];
        $page['mainEntity'] = ['@id' => $url.'#service'];

        $service = [
            '@type' => 'Service', '@id' => $url.'#service', 'name' => $title, 'serviceType' => $serviceType, 'category' => $group, 'url' => $url,
            'inLanguage' => $this->context->languageTag($locale), 'provider' => ['@id' => $this->context->organizationId()],
            'audience' => ['@type' => 'Audience', 'audienceType' => $group], 'areaServed' => ['@type' => 'Country', 'name' => $country],
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];

        if ($summary !== null && $summary !== '') {
            $service['description'] = $summary;
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, $service, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The Our Services hub (spec 082): a `CollectionPage` whose flat `ItemList` names every service page in the order of the cards
     * the visitor sees, and its questions.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $services  the service pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function serviceOfferingHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $services, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $services, $faq);
    }

    /**
     * The catalogues hub (spec 085): a `CollectionPage` whose flat `ItemList` names every catalogue page in the order of the cards.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array{name: string, url: string, image?: string}>  $catalogues  the catalogue pages the hub lists, in order, each with the picture of its tile
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function catalogHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $catalogues, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $catalogues, $faq);
    }

    /**
     * One catalogue page (spec 085, spec 112): a page of the hub that lists its fabrics, series by series, and names its PDF. It states no price.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Question>  $faq
     * @param  array<string, mixed>|null  $book  CatalogBook's book
     * @return array<string, mixed>
     */
    public function catalog(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, ?array $hub, array $faq = [], ?array $book = null): array
    {
        $page = $this->webPage('CollectionPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId($locale)]] : [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = ['@type' => 'Thing', 'name' => $title];
        $nodes = $book === null ? [] : $this->catalogNodes($book, $locale);

        if ($book !== null) {
            $page['mainEntity'] = ['@id' => $url.'#fabrics'];
            $page['hasPart'] = [['@id' => $url.'#pdf']];
            $page += $book['updated'] === null ? [] : ['dateModified' => $book['updated']['iso']];
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$nodes, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The fabrics of a catalogue as one list, in the order and under the numbers the page shows, and its PDF as a document.
     *
     * @param  array<string, mixed>  $book
     * @return list<array<string, mixed>>
     */
    private function catalogNodes(array $book, string $locale): array
    {
        $items = [];

        foreach ($book['series'] as $series) {
            foreach ($series['fabrics'] as $fabric) {
                $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $series['name'].': '.$fabric['name']] + ($fabric['image'] === null ? [] : ['image' => $fabric['image']->url]);
            }
        }

        return [
            ['@type' => 'ItemList', '@id' => $book['url'].'#fabrics', 'name' => $book['title'], 'numberOfItems' => count($items), 'itemListElement' => $items],
            array_filter([
                '@type' => 'DigitalDocument', '@id' => $book['url'].'#pdf', 'name' => $book['title'].' (PDF)', 'url' => $book['pdfUrl'], 'encodingFormat' => 'application/pdf',
                'inLanguage' => $locale, 'dateModified' => $book['updated']['iso'] ?? null, 'isPartOf' => ['@id' => $book['url'].'#webpage'],
            ]),
        ];
    }

    /**
     * The mounting hub (spec 084): a `CollectionPage` whose flat `ItemList` names every mounting type page in the order of the cards.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $types  the mounting type pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function mountingHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $types, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $types, $faq);
    }

    /**
     * One mounting type page (spec 084): a page of the hub that explains one way of mounting a pleated blind, with its questions. It
     * claims no price or duration; it only says what the page is about.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Question>  $faq
     * @param  array{name: string, steps: list<string>}|null  $steps  the numbered steps the page shows, for the how-to node
     * @return array<string, mixed>
     */
    public function mounting(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, ?array $hub, array $faq = [], ?array $steps = null): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId($locale)]] : [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = array_filter(['@type' => 'Thing', 'name' => $title, 'description' => $summary], static fn (mixed $value): bool => $value !== null && $value !== '');
        $nodes = [$page];

        if ($steps !== null) {
            $page['mainEntity'] = ['@id' => $url.'#howto'];
            $nodes = [$page, [
                '@type' => 'HowTo', '@id' => $url.'#howto', 'name' => $steps['name'], 'inLanguage' => $this->context->languageTag($locale), 'mainEntityOfPage' => ['@id' => $url.'#webpage'],
                'step' => array_map(static fn (string $text, int $index): array => ['@type' => 'HowToStep', 'position' => $index + 1, 'text' => $text], $steps['steps'], array_keys($steps['steps'])),
            ]];
        }

        return $this->document($url, $locale, $breadcrumbs, [...$nodes, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The blog index (spec 093): a `CollectionPage` whose main entity is the `Blog`, which names the posts the page shows (`blogPost`, only the
     * visible ones), plus the same posts as an ordered `ItemList`. Nothing is said about dates the page does not show, and no questions are
     * written: the index tells about the blog, the posts tell about their subjects.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array{name: string, url: string, date: ?string}>  $posts  the posts of this page, in order
     * @return array<string, mixed>
     */
    public function blogIndex(string $title, ?string $description, string $url, string $locale, array $breadcrumbs, array $posts, int $offset = 0): array
    {
        $page = $this->webPage('CollectionPage', $title, $url, $locale, $description);
        $page['mainEntity'] = ['@id' => $url.'#blog'];
        $blog = array_filter([
            '@type' => 'Blog', '@id' => $url.'#blog', 'name' => $title, 'url' => $url, 'description' => $description === '' ? null : $description,
            'inLanguage' => $this->context->languageTag($locale), 'publisher' => ['@id' => $this->context->organizationId()],
            'blogPost' => array_map(static fn (array $post): array => array_filter(['@type' => 'BlogPosting', '@id' => $post['url'].'#article', 'url' => $post['url'], 'headline' => $post['name'], 'datePublished' => $post['date']], static fn (mixed $value): bool => $value !== null), $posts),
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
        $nodes = [$page, $blog];

        if ($posts !== []) {
            $nodes[] = ['@type' => 'ItemList', '@id' => $url.'#list', 'numberOfItems' => count($posts), 'itemListElement' => array_map(
                static fn (array $post, int $index): array => ['@type' => 'ListItem', 'position' => $offset + $index + 1, 'url' => $post['url'], 'name' => $post['name']],
                $posts,
                array_keys($posts),
            )];
        }

        return $this->document($url, $locale, $breadcrumbs, $nodes);
    }

    /**
     * One blog category page (spec 093): a `CollectionPage` of the posts it holds, a part of the blog index, with its ordered `ItemList`.
     *
     * @param  list<Crumb>  $breadcrumbs  home, blog, the category
     * @param  array{name: string, url: string}  $blog  the blog index
     * @param  list<array{name: string, url: string}>  $posts  the posts of this page, in order
     * @return array<string, mixed>
     */
    public function blogCategory(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $blog, array $posts, int $offset = 0): array
    {
        $page = $this->webPage('CollectionPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = [['@id' => $this->context->websiteId($locale)], ['@id' => $blog['url'].'#webpage']];
        $page['about'] = ['@type' => 'Thing', 'name' => $title];

        if ($posts !== []) {
            $page['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($posts), 'itemListElement' => array_map(
                static fn (array $post, int $index): array => ['@type' => 'ListItem', 'position' => $offset + $index + 1, 'url' => $post['url'], 'name' => $post['name']],
                $posts,
                array_keys($posts),
            )];
        }

        return $this->document($url, $locale, $breadcrumbs, [$page]);
    }

    /**
     * The brands hub (spec 083): a `CollectionPage` whose flat `ItemList` names every brand page in the order of the cards.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $brands  the brand pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function brandHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $brands, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $brands, $faq);
    }

    /**
     * One brand page (spec 083): a `CollectionPage` of the brand's products whose main entity is the `Brand` itself, so search
     * engines connect the brand name on the products with this page. Only what the editor wrote is stated about the brand.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Crumb>  $products  the brand's products as the page lists them
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function brand(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $name, ?array $hub, array $products, array $faq = []): array
    {
        $page = $this->webPage('CollectionPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId($locale)]] : [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = ['@id' => $url.'#brand'];
        $page['mainEntity'] = ['@id' => $url.'#brand'];

        $brand = array_filter(['@type' => 'Brand', '@id' => $url.'#brand', 'name' => $name, 'url' => $url, 'description' => $summary === '' ? null : $summary, 'mainEntityOfPage' => ['@id' => $url.'#webpage']]);
        $nodes = [$page, $brand];

        // The listed products as list items, not typed products: a `Product` without its offer is an invalid product item.
        if ($products !== []) {
            $nodes[] = ['@type' => 'ItemList', '@id' => $url.'#list', 'numberOfItems' => count($products), 'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => $item['url'], 'name' => $item['name']],
                $products,
                array_keys($products),
            )];
        }

        return $this->document($url, $locale, $breadcrumbs, [...$nodes, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * One service page (spec 082): a page of the hub and the service it is about, offered by the shop. No price, region or visit
     * claim is made here; those depend on the settings and are shown beside the text, not in the structured data.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function serviceOffering(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $serviceType, string $country, ?array $hub, array $faq = []): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId($locale)]] : [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = ['@id' => $url.'#service'];
        $page['mainEntity'] = ['@id' => $url.'#service'];

        $service = [
            '@type' => 'Service', '@id' => $url.'#service', 'name' => $title, 'serviceType' => $serviceType, 'url' => $url,
            'inLanguage' => $this->context->languageTag($locale), 'provider' => ['@id' => $this->context->organizationId()],
            'areaServed' => ['@type' => 'Country', 'name' => $country], 'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];

        if ($summary !== null && $summary !== '') {
            $service['description'] = $summary;
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, $service, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * A content page: `WebPage` (or `ContactPage` with the full local business on the contact and showroom pages) plus a
     * `FAQPage` when the page shows questions (SD-18: no HowTo).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Question>  $faq
     * @param  array{name: string, url: string}|null  $hub  the page that lists this one
     * @param  string|null  $modified  when the text last changed (ISO 8601)
     * @return array<string, mixed>
     */
    public function page(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $faq = [], bool $contact = false, ?array $hub = null, ?string $modified = null): array
    {
        $page = $this->webPage($contact ? 'ContactPage' : 'WebPage', $title, $url, $locale, $summary);

        if ($hub !== null) {
            $page['isPartOf'] = [['@id' => $this->context->websiteId($locale)], ['@id' => $hub['url'].'#webpage']];
        }

        if ($modified !== null) {
            $page['dateModified'] = $modified;
        }

        $nodes = [$page, ...$this->faq($url, $locale, $faq)];

        if ($contact) {
            $nodes[] = $this->store->toArray($url, $locale);
        }

        return $this->document($url, $locale, $breadcrumbs, $nodes);
    }

    /**
     * The corporate hub (spec 090): a `CollectionPage` whose flat `ItemList` names every member the cards list, in order.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array{name: string, url: string}>  $members
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function corporateHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $members, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $members, $faq);
    }

    /**
     * One corporate page (spec 090): the About page is an `AboutPage` that is about the organisation; the Gallery page with photos is an
     * `ImageGallery` that lists every photo it shows (spec 095); every other one is a `WebPage`. All carry the breadcrumb and the questions.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Question>  $faq
     * @param  list<ResponsiveImage>  $pictures  the gallery photos in page order
     * @return array<string, mixed>
     */
    public function corporatePage(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, bool $about, array $faq = [], array $pictures = []): array
    {
        $page = $this->webPage($about ? 'AboutPage' : ($pictures === [] ? 'WebPage' : 'ImageGallery'), $title, $url, $locale, $summary);

        if ($about) {
            $page['about'] = ['@id' => $this->context->organizationId()];
        }

        if ($pictures !== []) {
            $page['primaryImageOfPage'] = ['@id' => $pictures[0]->url];
            $page['image'] = array_map(fn (ResponsiveImage $picture): array => $this->imageObject($picture, $locale), $pictures);
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The References page (spec 098, ADR-0823): a `CollectionPage` whose main entities are its logo groups, each a `Collection` (two
     * `ItemList`s on one page are refused by Google, SD-60) of the organisations it names with their logo and, for a brand with a country, that country. The logos are the brands' own marks, so
     * they are named as each organisation's `logo` and never as pictures the shop made (no creator, credit or rights holder).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array{name: string, logos: list<array{image: ResponsiveImage, name: string, note: string|null, country_code: string|null}>}>  $groups
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function referencesPage(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $groups, array $faq = []): array
    {
        $page = $this->webPage('CollectionPage', $title, $url, $locale, $summary);
        $page['mainEntity'] = array_map(static fn (array $group, int $index): array => [
            '@type' => 'Collection', '@id' => $url.'#references-'.($index + 1), 'name' => $group['name'], 'collectionSize' => count($group['logos']),
            'mentions' => array_map(static fn (array $logo): array => array_filter([
                '@type' => 'Organization', 'name' => $logo['name'],
                'logo' => ['@type' => 'ImageObject', 'url' => $logo['image']->url, 'width' => $logo['image']->width, 'height' => $logo['image']->height],
                // Google reads the two-letter ISO code; a country the shop does not list keeps its written name.
                'address' => $logo['note'] === null ? null : ['@type' => 'PostalAddress', 'addressCountry' => $logo['country_code'] ?? $logo['note']],
            ], static fn (mixed $value): bool => $value !== null), $group['logos']),
        ], $groups, array_keys($groups));

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The dealership page (spec 098 §5, spec 108): a `WebPage` whose main entity is the list of countries a dealer may apply from, each
     * a `Country` with its ISO 3166-1 code, in the order the board draws them; the home country carries its provinces as
     * `AdministrativeArea`s with their plate codes.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  array{home: array{code: string, name: string}|null, provinces: list<array{code: string, name: string}>, featured: list<array{code: string, name: string}>, others: list<array{code: string, name: string}>}|null  $network
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function dealershipPage(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $networkName, ?array $network, array $faq = []): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);
        $countries = $network === null ? [] : [...($network['home'] === null ? [] : [$network['home']]), ...$network['featured'], ...$network['others']];
        $home = $network['home']['code'] ?? null;

        if ($countries !== []) {
            $page['mainEntity'] = ['@type' => 'ItemList', '@id' => $url.'#dealer-countries', 'name' => $networkName, 'numberOfItems' => count($countries), 'itemListElement' => array_map(
                static fn (array $country, int $position): array => ['@type' => 'ListItem', 'position' => $position + 1, 'item' => ['@type' => 'Country', 'name' => $country['name'], 'identifier' => $country['code']]
                    + ($country['code'] === $home && $network['provinces'] !== [] ? ['containsPlace' => array_map(static fn (array $province): array => ['@type' => 'AdministrativeArea', 'name' => $province['name'], 'identifier' => $province['code']], $network['provinces'])] : [])],
                $countries,
                array_keys($countries),
            )];
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * An information page (spec 087): a `WebPage`, or a `CollectionPage` with a flat `ItemList` when the page lists products or varieties, with its questions.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array{name: string, url: string}>  $items
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function infoPage(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $items, array $faq = []): array
    {
        return $items === [] ? $this->page($title, $summary, $url, $locale, $breadcrumbs, $faq) : $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $items, $faq);
    }

    /**
     * The prices page (spec 087, ADR-0826): the information page's document with its offer catalogue beside the page node. The page is
     * `about` the catalogue and dated by the last price change; the catalogue lists offers only, never `Product` nodes, so the product
     * rich result stays with the product pages.
     *
     * @param  array<string, mixed>  $document  what infoPage() gave
     * @param  array<string, mixed>  $catalog  the `OfferCatalog` node
     * @return array<string, mixed>
     */
    public function withPriceList(array $document, array $catalog, string $url, ?string $modified): array
    {
        if ($catalog === []) {
            return $document;
        }

        $graph = (array) ($document['@graph'] ?? []);

        foreach ($graph as $index => $node) {
            if (is_array($node) && ($node['@id'] ?? null) === $url.'#webpage') {
                $graph[$index] = array_filter([...$node, 'about' => ['@id' => $catalog['@id'] ?? $url.'#price-list'], 'dateModified' => $modified], static fn (mixed $value): bool => $value !== null);
            }
        }

        $graph[] = $catalog;
        $document['@graph'] = array_values($graph);

        return $document;
    }

    /**
     * The price calculator page (spec 104, ADR-0841): the information page's document with the calculator as a free `WebApplication`
     * beside the page node, which names it as its main entity and is dated by the last price change. No `offers`: the tool costs
     * nothing, and a price of zero on a shop's page would read as a product price.
     *
     * @param  array<string, mixed>  $document  what infoPage() gave
     * @return array<string, mixed>
     */
    public function withCalculator(array $document, string $name, ?string $description, string $url, string $locale, ?string $modified): array
    {
        $graph = (array) ($document['@graph'] ?? []);
        $id = $url.'#calculator';

        foreach ($graph as $index => $node) {
            if (is_array($node) && ($node['@id'] ?? null) === $url.'#webpage') {
                $graph[$index] = array_filter([...$node, 'mainEntity' => ['@id' => $id], 'dateModified' => $modified], static fn (mixed $value): bool => $value !== null);
            }
        }

        $graph[] = array_filter([
            '@type' => 'WebApplication',
            '@id' => $id,
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'inLanguage' => $locale,
            'applicationCategory' => 'UtilitiesApplication',
            'operatingSystem' => 'Web',
            'browserRequirements' => 'HTML5',
            'isAccessibleForFree' => true,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
        $document['@graph'] = array_values($graph);

        return $document;
    }

    /**
     * The features page (spec 105, ADR-0842): the information page's document whose page node is also a `TechArticle`, signed by its
     * author and dated by whichever changed last, its text or the products behind its sheet. Its main entity is the technical sheet as
     * an `ItemList` of `PropertyValue` rows (part, label, value), so a reader or an assistant gets the figures without the markup. No
     * `Product` node: the product rich result stays with the product pages.
     *
     * @param  array<string, mixed>  $document  what infoPage() gave
     * @param  array{parts: list<array{name: string, rows: list<array{label: string, value: string}>}>, updated: array{iso: string}|null}  $sheet
     * @param  array{name: string, url: string|null}|null  $author
     * @return array<string, mixed>
     */
    public function withFeatureSheet(array $document, array $sheet, string $title, string $url, string $listName, ?array $author, ?string $published, ?string $textModified): array
    {
        $graph = (array) ($document['@graph'] ?? []);
        $id = $url.'#feature-sheet';
        $modified = max(array_filter([$textModified, $sheet['updated']['iso'] ?? null], static fn (?string $date): bool => $date !== null) ?: [null]);
        $properties = [];

        foreach ($sheet['parts'] as $part) {
            foreach ($part['rows'] as $row) {
                $properties[] = ['@type' => 'PropertyValue', 'name' => $part['name'].' · '.$row['label'], 'value' => $row['value']];
            }
        }

        foreach ($graph as $index => $node) {
            if (is_array($node) && ($node['@id'] ?? null) === $url.'#webpage') {
                $graph[$index] = array_filter([
                    ...$node,
                    '@type' => ['WebPage', 'TechArticle'],
                    'headline' => $title,
                    'author' => $author === null ? ['@id' => $this->context->organizationId()] : array_filter(['@type' => 'Person', 'name' => $author['name'], 'url' => $author['url']], static fn (mixed $value): bool => $value !== null),
                    'publisher' => ['@id' => $this->context->organizationId()],
                    'datePublished' => $published,
                    'dateModified' => $modified,
                    'mainEntity' => $properties === [] ? null : ['@id' => $id],
                ], static fn (mixed $value): bool => $value !== null);
            }
        }

        if ($properties !== []) {
            $graph[] = [
                '@type' => 'ItemList',
                '@id' => $id,
                'name' => $listName,
                'numberOfItems' => count($properties),
                'itemListElement' => array_map(static fn (array $property, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'item' => $property], $properties, array_keys($properties)),
            ];
        }

        $document['@graph'] = array_values($graph);

        return $document;
    }

    /**
     * The colours page's chart (spec 107, ADR-0845): the page becomes a signed, dated collection whose main entity is the list of its
     * tones, each a set of colour terms with the colour's code and the place on the page that shows it.
     *
     * @param  array<string, mixed>  $document
     * @param  array{tones: list<array{key: string, name: string, shades: list<array{anchor: string, name: string, hex: string}>}>}  $chart
     * @param  array{name: string, url: string|null}|null  $author
     * @return array<string, mixed>
     */
    public function withColourChart(array $document, array $chart, string $title, string $url, string $listName, ?array $author, ?string $published, ?string $modified): array
    {
        $atlas = ['axes' => array_map(static fn (array $tone): array => [
            'key' => 'tone-'.$tone['key'],
            'name' => $tone['name'],
            'leaves' => array_map(static fn (array $shade): array => ['name' => $shade['name'], 'url' => $url.'#'.$shade['anchor'], 'code' => $shade['hex']], $tone['shades']),
            'groups' => [],
        ], $chart['tones'])];

        return $this->withVarietyAtlas($document, $atlas, $title, $url, $listName, $author, $published, $modified, '#colour-chart');
    }

    /**
     * The video page (spec 110): the information page's document with a `VideoObject` for every published video and the page as a
     * `CollectionPage` whose parts they are. A video kept in the library names its file (`contentUrl`), one kept with a provider its
     * player (`embedUrl`); the cover is the picture of the media library, never a picture of the provider.
     *
     * @param  array<string, mixed>  $document  what infoPage() gave
     * @param  list<array<string, mixed>>  $videos  VideoHall items
     * @return array<string, mixed>
     */
    public function withVideos(array $document, array $videos, string $url, string $locale): array
    {
        $graph = (array) ($document['@graph'] ?? []);
        $nodes = [];

        foreach ($videos as $video) {
            $nodes[] = array_filter([
                '@type' => 'VideoObject',
                '@id' => $url.'#video-'.$video['id'],
                'name' => $video['title'],
                'description' => $video['description'] ?? $video['title'],
                'thumbnailUrl' => $video['coverUrl'],
                'uploadDate' => $video['published'],
                'duration' => $video['iso'],
                'contentUrl' => $video['file'],
                'embedUrl' => $video['embed'],
                'inLanguage' => $locale,
                'transcript' => $video['transcript'],
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        foreach ($graph as $index => $node) {
            if (is_array($node) && ($node['@id'] ?? null) === $url.'#webpage') {
                $graph[$index] = [...$node, 'hasPart' => array_map(static fn (array $video): array => ['@id' => $video['@id']], $nodes)];
            }
        }

        return [...$document, '@graph' => [...$graph, ...$nodes]];
    }

    /**
     * The varieties page (spec 106, ADR-0843): the information page's document with its classification atlas beside the page node. The
     * page is a `CollectionPage` whose main entity is an `ItemList` of the axes; every axis is a `DefinedTermSet` and every variety a
     * `DefinedTerm` with the address of the page that owns it, so the list names the kinds without speaking for their pages.
     *
     * @param  array<string, mixed>  $document  what infoPage() gave
     * @param  array{axes: list<array{key: string, name: string, leaves: list<array{name: string, url: string, code?: string}>, groups: list<array{name: string, leaves: list<array{name: string, url: string}>}>}>}  $atlas
     * @param  array{name: string, url: string|null}|null  $author
     * @return array<string, mixed>
     */
    public function withVarietyAtlas(array $document, array $atlas, string $title, string $url, string $listName, ?array $author, ?string $published, ?string $modified, string $fragment = '#variety-atlas'): array
    {
        $graph = (array) ($document['@graph'] ?? []);
        $id = $url.$fragment;
        $absolute = fn (string $path): string => str_starts_with($path, 'http') ? $path : $this->context->site().$path;
        $sets = [];

        foreach ($atlas['axes'] as $axis) {
            $leaves = $axis['leaves'] !== [] ? $axis['leaves'] : array_merge([], ...array_column($axis['groups'], 'leaves'));
            $sets[] = [
                '@type' => 'DefinedTermSet',
                '@id' => $url.'#variety-'.$axis['key'],
                'name' => $axis['name'],
                'hasDefinedTerm' => array_map(static fn (array $leaf): array => array_filter(['@type' => 'DefinedTerm', 'name' => $leaf['name'], 'termCode' => $leaf['code'] ?? null, 'url' => $absolute($leaf['url'])], static fn (mixed $value): bool => $value !== null), $leaves),
            ];
        }

        foreach ($graph as $index => $node) {
            if (is_array($node) && ($node['@id'] ?? null) === $url.'#webpage') {
                $graph[$index] = array_filter([
                    ...$node,
                    '@type' => ['WebPage', 'CollectionPage'],
                    'headline' => $title,
                    'author' => $author === null ? ['@id' => $this->context->organizationId()] : array_filter(['@type' => 'Person', 'name' => $author['name'], 'url' => $author['url']], static fn (mixed $value): bool => $value !== null),
                    'publisher' => ['@id' => $this->context->organizationId()],
                    'datePublished' => $published,
                    'dateModified' => $modified,
                    'mainEntity' => $sets === [] ? null : ['@id' => $id],
                ], static fn (mixed $value): bool => $value !== null);
            }
        }

        if ($sets !== []) {
            $graph[] = [
                '@type' => 'ItemList',
                '@id' => $id,
                'name' => $listName,
                'numberOfItems' => count($sets),
                'itemListElement' => array_map(static fn (array $set, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'item' => $set], $sets, array_keys($sets)),
            ];
        }

        $document['@graph'] = array_values($graph);

        return $document;
    }

    /**
     * A blog post: its page, the `BlogPosting` with author, picture and dates, and its questions (SD-50).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Question>  $faq
     * @param  list<string>  $sections  the second-level headings of the article, the same ones its table of contents lists
     * @param  array{name: string, steps: list<string>}|null  $steps  the numbered steps an instruction post shows, for the how-to node (ADR-0851)
     * @return array<string, mixed>
     */
    public function post(string $title, ?string $excerpt, string $url, string $locale, array $breadcrumbs, ?string $author, ?string $published, ?string $modified, ?string $image = null, ?string $authorUrl = null, array $faq = [], array $sections = [], ?array $steps = null): array
    {
        $article = array_filter([
            '@type' => 'BlogPosting', '@id' => $url.'#article', 'headline' => $title, 'url' => $url, 'inLanguage' => $this->context->languageTag($locale),
            'datePublished' => $published, 'dateModified' => $modified, 'description' => $excerpt === '' ? null : $excerpt, 'image' => $image,
            // A post with no named person is written by the shop's team: the organisation is its author.
            'author' => $author === null ? ['@id' => $this->context->organizationId()] : array_filter(['@type' => 'Person', 'name' => $author, 'url' => $authorUrl], static fn (mixed $value): bool => $value !== null),
            'publisher' => ['@id' => $this->context->organizationId()],
            'articleSection' => $sections === [] ? null : $sections,
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ], static fn (mixed $value): bool => $value !== null);

        $howTo = $steps === null ? [] : [[
            '@type' => 'HowTo', '@id' => $url.'#howto', 'name' => $steps['name'], 'inLanguage' => $this->context->languageTag($locale), 'mainEntityOfPage' => ['@id' => $url.'#webpage'],
            'step' => array_map(static fn (string $text, int $index): array => ['@type' => 'HowToStep', 'position' => $index + 1, 'text' => $text], $steps['steps'], array_keys($steps['steps'])),
        ]];

        return $this->document($url, $locale, $breadcrumbs, [$this->webPage('WebPage', $title, $url, $locale, $excerpt), $article, ...$howTo, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * @param  list<Crumb>  $breadcrumbs
     * @param  array{count: int, average: string, distribution: array<int, int>}|null  $ratingSummary  approved product reviews only; null means none (SD-15, SD-17)
     * @param  list<array{rating: int, title: string|null, body: string|null, author: string, date: string, reply: string|null, locale?: string}>  $reviews  the same approved reviews the page shows
     * @param  list<Question>  $faq
     * @param  list<array{question: string, answer: string, author: string, date: string, asked: string, locale: string, helpful: int}>  $questions  the published questions the page shows (SD-53)
     * @return array<string, mixed>
     */
    public function product(Product $product, string $name, ?string $description, string $url, array $breadcrumbs, ?array $ratingSummary = null, array $reviews = [], ?string $locale = null, array $faq = [], ?ProductVariant $variant = null, array $questions = []): array
    {
        $locale ??= app()->getLocale();
        $item = $this->products->toArray($product, $name, $description, $url, $locale, $ratingSummary, $reviews, $variant, $questions);

        $family = $this->families->toArray($product, $item, $locale);

        if ($family !== null) {
            $item['isVariantOf'] = ['@id' => $family['@id']];
        }

        return $this->document($url, $locale, $breadcrumbs, [$this->webPage('WebPage', $name, $url, $locale, null), $item, ...($family === null ? [] : [$family]), ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The home page graph: the organisation, the site with its search action, the shop as a local business (SD-21…SD-24), the
     * page itself and, when the page shows its model row, that row as an `ItemList`: the same cards, in the same order, under the
     * same heading, so search engines and AI agents read the range the visitor sees.
     *
     * @param  string  $homeUrl  absolute home address in the page's language
     * @param  string  $searchUrl  absolute search page address in the page's language
     * @param  array{name: string, description: string, items: list<array{name: string, url: string}>}|null  $models  the model row; item addresses are site paths
     * @param  array{name: string, description: string, items: list<array{name: string, url: string}>}|null  $prices  the price section's products in tab order
     * @param  HomeFacts|null  $facts  the page's description, main image, and last change
     * @param  list<Question>  $faq  the questions the page shows under its article, word for word (spec 097, SD-52)
     * @return array<string, mixed>
     */
    public function home(string $homeUrl, string $searchUrl, string $locale, ?array $models = null, ?array $prices = null, ?HomeFacts $facts = null, array $faq = []): array
    {
        $site = $this->website($locale);
        $site['potentialAction'] = ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $searchUrl.'?q={search_term_string}'], 'query-input' => 'required name=search_term_string'];
        $page = $this->webPage('WebPage', $this->general->brand_name, $homeUrl, $locale, $facts->description ?? $this->general->brand_slogan[$locale] ?? null, false);
        $page = array_filter($page + [
            'primaryImageOfPage' => $facts?->image === null ? null : ['@type' => 'ImageObject', 'url' => $facts->image, 'caption' => $facts->imageAlt],
            'dateModified' => $facts?->modified,
        ], static fn (mixed $value): bool => $value !== null);
        $list = $models === null || $models['items'] === [] ? null : $this->homeList($homeUrl.'#models', $locale, $models);
        $priceList = $prices === null || $prices['items'] === [] ? null : $this->homePrices($homeUrl, $locale, $prices);

        return ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([
            $this->organization->toArray(withShipping: true), $site, $this->store->toArray($homeUrl, $locale, $facts?->image), $page, $list, $priceList,
            ...$this->faq($homeUrl, $locale, $faq),
            ...$this->apps->nodes(),
        ]))];
    }

    /**
     * The model row the home page shows: the same entries in the same order under the same heading. Entries are plain list items with
     * a name and an address; no product or offer is claimed on a page that is not its own. It is the page's only `ItemList`: Google
     * refuses every list of a page that has two (SD-60).
     *
     * @param  array{name: string, description: string, items: list<array{name: string, url: string}>}  $list
     * @return array<string, mixed>
     */
    private function homeList(string $id, string $locale, array $list): array
    {
        $origin = rtrim($this->general->site_url, '/');

        return [
            '@type' => 'ItemList', '@id' => $id, 'name' => $list['name'], 'description' => $list['description'],
            'inLanguage' => $this->context->languageTag($locale), 'numberOfItems' => count($list['items']), 'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
            'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => str_starts_with($item['url'], 'http') ? $item['url'] : $origin.$item['url'], 'name' => $item['name']],
                $list['items'],
                array_keys($list['items']),
            ),
        ];
    }

    /**
     * The price section of the home page: a part of the page that names the product pages it shows, in tab order. Not an `ItemList`,
     * because the model row is the page's one list (SD-60).
     *
     * @param  array{name: string, description: string, items: list<array{name: string, url: string}>}  $prices
     * @return array<string, mixed>
     */
    private function homePrices(string $homeUrl, string $locale, array $prices): array
    {
        $origin = rtrim($this->general->site_url, '/');

        return [
            '@type' => 'WebPageElement', '@id' => $homeUrl.'#prices', 'name' => $prices['name'], 'description' => $prices['description'],
            'inLanguage' => $this->context->languageTag($locale), 'isPartOf' => ['@id' => $homeUrl.'#webpage'],
            'hasPart' => array_map(static function (array $item) use ($origin): array {
                $url = str_starts_with($item['url'], 'http') ? $item['url'] : $origin.$item['url'];

                return ['@type' => 'WebPage', '@id' => $url.'#webpage', 'url' => $url, 'name' => $item['name']];
            }, $prices['items']),
        ];
    }

    /**
     * The visible breadcrumb is the JSON-LD breadcrumb: same items, same order, the page itself last and not a link (SD-28).
     *
     * @param  list<Crumb>  $trail
     * @return list<array{label: string, url?: string}>
     */
    public function crumbs(array $trail): array
    {
        $last = array_key_last($trail);

        return array_map(fn (array $item, int $index): array => $index === $last ? ['label' => $item['name']] : ['label' => $item['name'], 'url' => $this->visibleAddress($item['url'])], $trail, array_keys($trail));
    }

    /**
     * A link of the page itself stays on the host the visitor is on. The structured data keeps the full address; the visible
     * link to the same page must not read as a link to another website where the request host differs from the site address.
     */
    private function visibleAddress(string $url): string
    {
        $origin = rtrim($this->general->site_url, '/');

        return str_starts_with($url, $origin.'/') ? substr($url, strlen($origin)) : $url;
    }

    /**
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    private function document(string $url, string $locale, array $breadcrumbs, array $nodes): array
    {
        $statesTheOrganisation = array_filter($nodes, static fn (array $node): bool => in_array($node['@type'] ?? null, self::ORGANISATION_PAGE_TYPES, true)) !== [];

        return ['@context' => 'https://schema.org', '@graph' => $this->absolute([$statesTheOrganisation ? $this->organization->toArray() : $this->organization->compact(), $this->website($locale), $this->breadcrumbs($url, $breadcrumbs), ...$nodes])];
    }

    /**
     * Every address and identifier of the structured data is a full one (a validator resolves none against the page).
     *
     * @param  array<int|string, mixed>  $node
     * @return array<int|string, mixed>
     */
    private function absolute(array $node): array
    {
        $origin = rtrim($this->general->site_url, '/');

        foreach ($node as $key => $value) {
            $node[$key] = match (true) {
                is_array($value) => $this->absolute($value),
                in_array($key, ['url', '@id', 'item', 'contentUrl', 'image'], true) && is_string($value) && str_starts_with($value, '/') && ! str_starts_with($value, '//') => $origin.$value,
                default => $value,
            };
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private function website(string $locale): array
    {
        $developer = array_filter(['@type' => 'Organization', 'name' => trim($this->general->developer_name), 'url' => trim($this->general->developer_url)], static fn (string $value): bool => $value !== '');

        return array_filter([
            '@type' => 'WebSite', '@id' => $this->context->websiteId($locale), 'url' => $this->urls->absolute('', $locale), 'name' => $this->general->brand_name, 'alternateName' => $this->brandNames->alternates() ?: null,
            'inLanguage' => $this->context->languageTag($locale), 'publisher' => ['@id' => $this->context->organizationId()],
            // The company that built the site (general.developer_*); it is named as the site's maker, never as its publisher.
            'creator' => isset($developer['name'], $developer['url']) ? $developer : null,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * A photo the shop took (Google image metadata): its file, size and description, and the shop as its maker, credit and rights holder.
     *
     * @return array<string, mixed>
     */
    private function imageObject(ResponsiveImage $picture, string $locale): array
    {
        return array_filter([
            '@type' => 'ImageObject', '@id' => $picture->url, 'contentUrl' => $picture->url, 'caption' => $picture->alt, 'width' => $picture->width,
            'height' => $picture->height, 'inLanguage' => $this->context->languageTag($locale), 'creator' => ['@id' => $this->context->organizationId()],
            'creditText' => $this->general->brand_name, 'copyrightHolder' => ['@id' => $this->context->organizationId()], 'copyrightNotice' => $this->general->brand_name,
        ], static fn (mixed $value): bool => $value !== '' && $value !== 0);
    }

    /**
     * Every page node names the site it belongs to and the shop behind it by identifier (SD-05).
     *
     * @return array<string, mixed>
     */
    private function webPage(string $type, string $name, string $url, string $locale, ?string $description, bool $hasBreadcrumb = true): array
    {
        return array_filter([
            '@type' => $type, '@id' => $url.'#webpage', 'url' => $url, 'name' => $name, 'inLanguage' => $this->context->languageTag($locale),
            'description' => $description, 'isPartOf' => ['@id' => $this->context->websiteId($locale)], 'provider' => ['@id' => $this->context->storeId()],
            'breadcrumb' => $hasBreadcrumb ? ['@id' => $url.'#breadcrumb'] : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @param  list<Question>  $items  the questions the page shows, word for word (SD-52)
     * @return list<array<string, mixed>>
     */
    private function faq(string $url, string $locale, array $items): array
    {
        return $items === [] ? [] : [[
            '@type' => 'FAQPage', '@id' => $url.'#faq', 'inLanguage' => $this->context->languageTag($locale),
            'mainEntity' => array_map(static fn (array $item): array => ['@type' => 'Question', 'name' => $item['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => RichText::plain($item['answer'])]], $items),
        ]];
    }

    /**
     * @param  list<Crumb>  $items
     * @return array<string, mixed>
     */
    private function breadcrumbs(string $url, array $items): array
    {
        $list = [];

        foreach ($items as $index => $item) {
            $list[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url']];
        }

        return ['@type' => 'BreadcrumbList', '@id' => $url.'#breadcrumb', 'itemListElement' => $list];
    }
}
