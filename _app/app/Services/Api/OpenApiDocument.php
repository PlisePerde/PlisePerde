<?php

declare(strict_types=1);

namespace App\Services\Api;

use App\Services\Localization\Locales;
use App\Settings\GeneralSettings;

/**
 * The OpenAPI 3.1 description of the public read-only API (API-07).
 */
final readonly class OpenApiDocument
{
    public function __construct(private GeneralSettings $general, private Locales $locales) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $lang = ['name' => 'lang', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => $this->locales->codes(), 'default' => $this->locales->default()->code]];
        $cursor = ['name' => 'cursor', 'in' => 'query', 'schema' => ['type' => 'string']];
        $ok = static fn (string $schema): array => ['200' => ['description' => 'OK', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/'.$schema]]]], '429' => ['description' => 'Too many requests']];
        $price = ['type' => ['object', 'null'], 'required' => ['amount_minor', 'currency_code', 'vat_included'], 'properties' => ['amount_minor' => ['type' => 'integer'], 'currency_code' => ['type' => 'string'], 'vat_included' => ['type' => 'boolean']]];
        $availability = ['type' => 'string', 'enum' => ['in_stock', 'out_of_stock']];
        $page = static fn (string $item): array => ['type' => 'object', 'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/'.$item]], 'next_cursor' => ['type' => ['string', 'null']]]];

        return [
            'openapi' => '3.1.0',
            'info' => ['title' => $this->general->brand_name.' catalogue API', 'version' => '1.0.0'],
            'servers' => [['url' => rtrim($this->general->site_url, '/')]],
            'paths' => [
                '/api/v1/products' => ['get' => ['summary' => 'Published products', 'parameters' => [$lang, $cursor], 'responses' => $ok('ProductPage')]],
                '/api/v1/products/{id}' => ['get' => ['summary' => 'One product', 'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'description' => 'ULID']], $lang], 'responses' => [...$ok('Product'), '404' => ['description' => 'Unknown product']]]],
                '/api/v1/categories' => ['get' => ['summary' => 'Published categories', 'parameters' => [$lang, $cursor], 'responses' => $ok('CategoryPage')]],
            ],
            'components' => ['schemas' => [
                'Price' => $price,
                'Product' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string'], 'name' => ['type' => 'string'], 'url' => ['type' => 'string'], 'description' => ['type' => ['string', 'null']], 'brand' => ['type' => 'string'], 'price' => $price, 'availability' => $availability, 'lead_time_days' => ['type' => ['integer', 'null']], 'variants' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['sku' => ['type' => 'string'], 'price' => $price, 'availability' => $availability]]]]],
                'Category' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string'], 'name' => ['type' => 'string'], 'url' => ['type' => 'string'], 'parent_id' => ['type' => ['string', 'null']]]],
                'ProductPage' => $page('Product'),
                'CategoryPage' => $page('Category'),
            ]],
        ];
    }
}
