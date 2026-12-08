<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

/**
 * Joins the editor's JSON-LD fragment to the page graph (SD-06): a fragment of a type the page already has is merged into that
 * node, any other allowed type is added. The facts the shop computes stay computed: the offer price, currency and availability
 * are written again after the merge, a fragment never adds an offer or a rating of its own, and it never creates a second
 * product or offer node (SD-04, SD-08, SD-15).
 */
final class SchemaOverrideMerger
{
    /** @var list<string> the node types a fragment may carry */
    public const array ALLOWED_TYPES = ['Product', 'CollectionPage', 'BlogPosting', 'WebPage', 'FAQPage', 'ContactPage'];

    private const array PAGE_TYPES = ['WebPage', 'CollectionPage', 'ContactPage'];

    private const array COMPUTED_OFFER_FIELDS = ['price', 'priceCurrency', 'availability', 'priceValidUntil', 'priceSpecification'];

    private const array NEVER_FROM_FRAGMENT = ['@context', '@id', 'aggregateRating', 'review'];

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>|null  $fragment
     * @return array<string, mixed>
     */
    public static function merge(array $document, ?array $fragment): array
    {
        $type = is_array($fragment) ? ($fragment['@type'] ?? null) : null;

        if (! is_array($fragment) || ! is_string($type) || ! in_array($type, self::ALLOWED_TYPES, true)) {
            return $document;
        }

        $fragment = array_diff_key($fragment, array_flip(self::NEVER_FROM_FRAGMENT));
        /** @var list<array<string, mixed>> $graph */
        $graph = array_values((array) ($document['@graph'] ?? []));
        $position = self::positionOf($graph, $type);

        if ($position === null) {
            // A product fragment on a page without a product would have to invent an offer; its offer is dropped.
            $graph[] = $type === 'Product' ? array_diff_key($fragment, ['offers' => true]) : $fragment;
        } else {
            $graph[$position] = self::into($graph[$position], $fragment);
        }

        $document['@graph'] = $graph;

        return $document;
    }

    /**
     * @param  list<array<string, mixed>>  $graph
     */
    private static function positionOf(array $graph, string $type): ?int
    {
        $family = in_array($type, self::PAGE_TYPES, true) ? self::PAGE_TYPES : [$type];

        foreach ($graph as $position => $node) {
            if (in_array($node['@type'] ?? null, $family, true)) {
                return $position;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $fragment
     * @return array<string, mixed>
     */
    private static function into(array $node, array $fragment): array
    {
        $offers = $fragment['offers'] ?? null;
        unset($fragment['offers']);
        $merged = array_replace($node, $fragment);

        if (isset($node['offers']) && is_array($offers) && ! array_is_list($offers)) {
            $computed = array_intersect_key((array) $node['offers'], array_flip(self::COMPUTED_OFFER_FIELDS));
            $merged['offers'] = [...array_diff_key(array_replace((array) $node['offers'], $offers), array_flip(self::COMPUTED_OFFER_FIELDS)), ...$computed, '@type' => 'Offer'];
        }

        return $merged;
    }
}
