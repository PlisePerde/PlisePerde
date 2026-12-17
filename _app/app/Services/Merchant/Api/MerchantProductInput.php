<?php

declare(strict_types=1);

namespace App\Services\Merchant\Api;

use App\Data\Merchant\FeedDefinition;

/**
 * Turns one feed row into a Merchant API `ProductInput` (products_v1): identity fields at the top, everything else in
 * `productAttributes`. A column without a value is left out. Money goes as `amountMicros` (a string of whole micro units) with its
 * currency, the sale window as an interval, handling times as strings of business days.
 */
final readonly class MerchantProductInput
{
    private const int MICRO_DIGITS = 6;

    private const array AVAILABILITY = ['in_stock' => 'IN_STOCK', 'out_of_stock' => 'OUT_OF_STOCK'];

    /**
     * @param  array<string, string>  $row  column => value of the feed file
     * @return array<string, mixed>
     */
    public function from(FeedDefinition $feed, array $row): array
    {
        $productType = trim($row['product_type'] ?? '');
        $attributes = [
            'title' => $row['title'] ?? '', 'description' => $row['description'] ?? '', 'link' => $row['link'] ?? '', 'imageLink' => $row['image_link'] ?? '',
            'brand' => $row['brand'] ?? '', 'condition' => 'NEW', 'color' => $row['color'] ?? '', 'mpn' => $row['mpn'] ?? '', 'size' => $row['size'] ?? '', 'material' => $row['material'] ?? '', 'itemGroupId' => $row['item_group_id'] ?? '',
            'googleProductCategory' => $row['google_product_category'] ?? '',
            'availability' => self::AVAILABILITY[$row['availability'] ?? ''] ?? 'OUT_OF_STOCK',
            'price' => $this->money($row['price'] ?? ''), 'salePrice' => $this->money($row['sale_price'] ?? ''),
            'salePriceEffectiveDate' => $this->interval($row['sale_price_effective_date'] ?? ''),
            'additionalImageLinks' => $this->list($row['additional_image_link'] ?? ''),
            // One full path ("Parent > Child") is one product type; splitting it at ">" would list every level as a type of its own.
            'productTypes' => $productType === '' ? [] : [$productType],
            'gtins' => $this->list($row['gtin'] ?? ''),
            'identifierExists' => ($row['identifier_exists'] ?? '') === 'no' ? false : null,
            'shipping' => $this->shipping($row['shipping'] ?? ''),
            'minHandlingTime' => $row['min_handling_time'] ?? '', 'maxHandlingTime' => $row['max_handling_time'] ?? '',
            'returnPolicyLabel' => $row['return_policy_label'] ?? '',
        ];

        foreach (range(0, 4) as $index) {
            $attributes['customLabel'.$index] = $row['custom_label_'.$index] ?? '';
        }

        return [
            'offerId' => $row['id'] ?? '',
            'contentLanguage' => $feed->locale,
            'feedLabel' => $feed->country,
            'productAttributes' => array_filter($attributes, static fn (mixed $value): bool => ! in_array($value, ['', null, []], true)),
        ];
    }

    /**
     * @return array{amountMicros: string, currencyCode: string}|null
     */
    private function money(string $value): ?array
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,6}))? ([A-Z]{3})$/', $value, $match) !== 1) {
            return null;
        }

        return ['amountMicros' => ltrim($match[1].str_pad($match[2], self::MICRO_DIGITS, '0'), '0') ?: '0', 'currencyCode' => $match[3]];
    }

    /**
     * @return array{startTime: string, endTime: string}|null
     */
    private function interval(string $value): ?array
    {
        [$start, $end] = array_pad(explode('/', $value, 2), 2, '');

        return $start === '' || $end === '' ? null : ['startTime' => $start, 'endTime' => $end];
    }

    /**
     * @return list<array{country: string, service: string, price: array{amountMicros: string, currencyCode: string}}>
     */
    private function shipping(string $value): array
    {
        $parts = explode(':', $value, 4);
        $price = count($parts) === 4 ? $this->money($parts[3]) : null;

        return $price === null || $parts[0] === '' ? [] : [['country' => $parts[0], 'service' => $parts[2], 'price' => $price]];
    }

    /**
     * @param  non-empty-string  $separator
     * @return list<string>
     */
    private function list(string $value, string $separator = ','): array
    {
        return array_values(array_filter(array_map(trim(...), explode($separator, $value)), static fn (string $item): bool => $item !== ''));
    }
}
