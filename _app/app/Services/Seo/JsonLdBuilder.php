<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Content\RichText;
use App\Services\Routing\ContentUrl;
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
    public function __construct(
        private GeneralSettings $general,
        private ContentUrl $urls,
        private SchemaContext $context,
        private OrganizationNode $organization,
        private StoreNode $store,
        private ProductNode $products,
        private ProductGroupNode $families,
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

        if ($systems !== []) {
            $collection['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($systems), 'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => $item['url'], 'name' => $item['name']],
                $systems,
                array_keys($systems),
            )];
            $collection['hasPart'] = array_map(static fn (array $item): array => ['@id' => $item['url'].'#webpage'], $systems);
        }

        return $this->document($url, $locale, $breadcrumbs, [$collection, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * One system page: a `WebPage` that is part of the site and of the systems hub, the made-to-measure service it is about
     * (offered across the country by the shop; no price or visit claim is made here) and its questions (spec 078).
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  list<Question>  $faq
     * @param  array{name: string, url: string}|null  $hub
     * @return array<string, mixed>
     */
    public function system(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $faq = [], ?array $hub = null, ?string $serviceType = null, ?string $country = null): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);

        if ($hub !== null) {
            $page['isPartOf'] = [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
        }

        $nodes = [$page];

        if ($serviceType !== null && $country !== null) {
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

            $nodes = [$page, $service];
        }

        return $this->document($url, $locale, $breadcrumbs, [...$nodes, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The comparisons hub: a `CollectionPage` whose `ItemList` and `hasPart` name every comparison page (spec 079).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $comparisons  the comparison pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function comparisonHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $comparisons, array $faq = []): array
    {
        $collection = $this->webPage('CollectionPage', $title, $url, $locale, $summary);

        if ($comparisons !== []) {
            $collection['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($comparisons), 'itemListElement' => array_map(
                static fn (array $item, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'url' => $item['url'], 'name' => $item['name']],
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
            $page['isPartOf'] = [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The service regions hub: a `CollectionPage` whose `ItemList` names the places a visitor starts from (spec 080).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Crumb>  $places  the places the hub lists, in order
     * @return array<string, mixed>
     */
    public function serviceRegionHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $places): array
    {
        $document = $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $places);
        $document['@graph'][] = $this->absolute($this->store->toArray($this->urls->absolute('', $locale)));

        return $document;
    }

    /**
     * One service region page (spec 080): the page, the place it is about and the service offered there. The place is an
     * `AdministrativeArea` (a `Country` for the whole country) contained in its parent place; the service names the shop as its
     * provider and the place as `areaServed`. `$serviceType` says what is honestly offered there: a visit and installation, or
     * delivery by cargo, so the markup never claims more than the page and the settings do.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the ancestors, the page
     * @param  list<Crumb>  $children  the regions this page leads to
     * @param  array{name: string, url: string}|null  $parent  the region this one is in, or the hub for the country page
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function serviceRegion(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $place, bool $isCountry, string $serviceType, ?array $parent, array $children = [], array $faq = []): array
    {
        $page = $this->webPage($children === [] ? 'WebPage' : 'CollectionPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = [['@id' => $this->context->websiteId()]];

        if ($parent !== null) {
            $page['isPartOf'][] = ['@id' => $parent['url'].'#webpage'];
        }
        $page['about'] = ['@id' => $url.'#place'];
        $page['mainEntity'] = ['@id' => $url.'#service'];

        if ($children !== []) {
            $page['hasPart'] = array_map(static fn (array $item): array => ['@id' => $item['url'].'#webpage'], $children);
        }

        $area = ['@type' => $isCountry ? 'Country' : 'AdministrativeArea', '@id' => $url.'#place', 'name' => $place];

        if (! $isCountry) {
            $area = $this->placeWithin($area, array_slice($breadcrumbs, 2, -1));
        }

        $service = [
            '@type' => 'Service', '@id' => $url.'#service', 'name' => $title, 'serviceType' => $serviceType, 'url' => $url,
            'inLanguage' => $this->context->languageTag($locale), 'provider' => ['@id' => $this->context->organizationId()],
            'areaServed' => ['@id' => $url.'#place'], 'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];

        if ($summary !== null && $summary !== '') {
            $service['description'] = $summary;
        }

        return $this->document($url, $locale, $breadcrumbs, [$page, $area, $service, $this->store->toArray($this->urls->absolute('', $locale)), ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * A place with the whole chain it lies in (a district in its side, the side in its province, the province in the country), so
     * a search engine reads every level from one page. The chain is the breadcrumb between the hub and the page, outermost first.
     *
     * @param  array<string, mixed>  $area
     * @param  list<Crumb>  $ancestors  the places above this one, outermost first
     * @return array<string, mixed>
     */
    private function placeWithin(array $area, array $ancestors): array
    {
        $within = null;

        foreach ($ancestors as $index => $ancestor) {
            $place = ['@type' => $index === 0 ? 'Country' : 'AdministrativeArea', 'name' => $ancestor['name'], 'url' => $ancestor['url']];
            $within = $within === null ? $place : $place + ['containedInPlace' => $within];
        }

        return $within === null ? $area : $area + ['containedInPlace' => $within];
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
     * @return array<string, mixed>
     */
    public function usageArea(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, string $serviceType, string $group, string $country, ?array $hub, array $faq = []): array
    {
        $page = $this->webPage('WebPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId()]] : [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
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
     * @param  list<Crumb>  $catalogues  the catalogue pages the hub lists, in order
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function catalogHub(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, array $catalogues, array $faq = []): array
    {
        return $this->comparisonHub($title, $summary, $url, $locale, $breadcrumbs, $catalogues, $faq);
    }

    /**
     * One catalogue page (spec 085): a page of the hub that presents one product group, with its questions. It states no price or number.
     *
     * @param  list<Crumb>  $breadcrumbs  home, hub, the page
     * @param  array{name: string, url: string}|null  $hub
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function catalog(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, ?array $hub, array $faq = []): array
    {
        $page = $this->webPage('CollectionPage', $title, $url, $locale, $summary);
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId()]] : [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = ['@type' => 'Thing', 'name' => $title];

        return $this->document($url, $locale, $breadcrumbs, [$page, ...$this->faq($url, $locale, $faq)]);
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
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId()]] : [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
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
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId()]] : [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
        $page['about'] = ['@id' => $url.'#brand'];
        $page['mainEntity'] = ['@id' => $url.'#brand'];

        if ($products !== []) {
            $page['hasPart'] = array_map(static fn (array $item): array => ['@type' => 'Product', 'name' => $item['name'], 'url' => $item['url']], $products);
        }

        $brand = array_filter(['@type' => 'Brand', '@id' => $url.'#brand', 'name' => $name, 'url' => $url, 'description' => $summary === '' ? null : $summary, 'mainEntityOfPage' => ['@id' => $url.'#webpage']]);

        return $this->document($url, $locale, $breadcrumbs, [$page, $brand, ...$this->faq($url, $locale, $faq)]);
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
        $page['isPartOf'] = $hub === null ? [['@id' => $this->context->websiteId()]] : [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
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
            $page['isPartOf'] = [['@id' => $this->context->websiteId()], ['@id' => $hub['url'].'#webpage']];
        }

        if ($modified !== null) {
            $page['dateModified'] = $modified;
        }

        $nodes = [$page, ...$this->faq($url, $locale, $faq)];

        if ($contact) {
            $nodes[] = $this->store->toArray($url);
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
     * One corporate page (spec 090): the About page is an `AboutPage` that is about the organisation; every other one is a `WebPage`. Both carry the breadcrumb and the questions.
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function corporatePage(string $title, ?string $summary, string $url, string $locale, array $breadcrumbs, bool $about, array $faq = []): array
    {
        $page = $this->webPage($about ? 'AboutPage' : 'WebPage', $title, $url, $locale, $summary);

        if ($about) {
            $page['about'] = ['@id' => $this->context->organizationId()];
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
     * A blog post: its page, the `BlogPosting` with author, picture and dates, and its questions (SD-50).
     *
     * @param  list<Crumb>  $breadcrumbs
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function post(string $title, ?string $excerpt, string $url, string $locale, array $breadcrumbs, ?string $author, ?string $published, ?string $modified, ?string $image = null, ?string $authorUrl = null, array $faq = []): array
    {
        $article = array_filter([
            '@type' => 'BlogPosting', '@id' => $url.'#article', 'headline' => $title, 'url' => $url, 'inLanguage' => $this->context->languageTag($locale),
            'datePublished' => $published, 'dateModified' => $modified, 'description' => $excerpt === '' ? null : $excerpt, 'image' => $image,
            'author' => $author === null ? null : array_filter(['@type' => 'Person', 'name' => $author, 'url' => $authorUrl], static fn (mixed $value): bool => $value !== null),
            'publisher' => ['@id' => $this->context->organizationId()],
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ], static fn (mixed $value): bool => $value !== null);

        return $this->document($url, $locale, $breadcrumbs, [$this->webPage('WebPage', $title, $url, $locale, $excerpt), $article, ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * @param  list<Crumb>  $breadcrumbs
     * @param  array{count: int, average: string, distribution: array<int, int>}|null  $ratingSummary  approved product reviews only; null means none (SD-15, SD-17)
     * @param  list<array{rating: int, title: string|null, body: string|null, author: string, date: string, reply: string|null, locale?: string}>  $reviews  the same approved reviews the page shows
     * @param  list<Question>  $faq
     * @return array<string, mixed>
     */
    public function product(Product $product, string $name, ?string $description, string $url, array $breadcrumbs, ?array $ratingSummary = null, array $reviews = [], ?string $locale = null, array $faq = [], ?ProductVariant $variant = null): array
    {
        $locale ??= app()->getLocale();
        $item = $this->products->toArray($product, $name, $description, $url, $locale, $ratingSummary, $reviews, $variant);

        $family = $this->families->toArray($product, (string) $item['@id'], $locale);

        if ($family !== null) {
            $item['isVariantOf'] = ['@id' => $family['@id']];
        }

        return $this->document($url, $locale, $breadcrumbs, [$this->webPage('WebPage', $name, $url, $locale, null), $item, ...($family === null ? [] : [$family]), ...$this->faq($url, $locale, $faq)]);
    }

    /**
     * The home page graph: the organisation, the site with its search action, the shop as a local business (SD-21…SD-24) and
     * the page itself.
     *
     * @param  string  $homeUrl  absolute home address in the page's language
     * @param  string  $searchUrl  absolute search page address in the page's language
     * @return array<string, mixed>
     */
    public function home(string $homeUrl, string $searchUrl, string $locale): array
    {
        $site = $this->website($locale);
        $site['potentialAction'] = ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $searchUrl.'?q={search_term_string}'], 'query-input' => 'required name=search_term_string'];

        return ['@context' => 'https://schema.org', '@graph' => [
            $this->organization->toArray(withShipping: true), $site, $this->store->toArray($homeUrl),
            $this->webPage('WebPage', $this->general->brand_name, $homeUrl, $locale, $this->general->brand_slogan[$locale] ?? null, false),
        ]];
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
        return ['@context' => 'https://schema.org', '@graph' => $this->absolute([$this->organization->toArray(), $this->website($locale), $this->breadcrumbs($url, $breadcrumbs), ...$nodes])];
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
                in_array($key, ['url', '@id', 'item'], true) && is_string($value) && str_starts_with($value, '/') && ! str_starts_with($value, '//') => $origin.$value,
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
        return [
            '@type' => 'WebSite', '@id' => $this->context->websiteId(), 'url' => $this->urls->absolute('', $locale), 'name' => $this->general->brand_name,
            'inLanguage' => $this->context->languageTag($locale), 'publisher' => ['@id' => $this->context->organizationId()],
        ];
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
            'description' => $description, 'isPartOf' => ['@id' => $this->context->websiteId()], 'provider' => ['@id' => $this->context->storeId()],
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
