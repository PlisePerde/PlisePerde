<?php

declare(strict_types=1);

namespace App\Services\Promotions;

/**
 * Normalizes one target or eligibility row from the form: only the field of its kind is kept, and the unique key is derived from
 * the kind and the value, so the same row can never be stored twice (marketing.md, `promotion_targets` / `promotion_eligibilities`).
 */
final class PromotionRowKeys
{
    private const array TARGET_FIELDS = ['product' => 'product_id', 'category' => 'category_id', 'variant' => 'variant_id', 'brand' => 'brand', 'tag' => 'tag'];

    /** Free text targets are keyed by a hash so the key stays inside its column whatever the name's length. */
    private const array TEXT_KINDS = ['brand', 'tag'];

    private const int HASH_LENGTH = 40;

    private const array ELIGIBILITY_FIELDS = ['zone' => 'zone_id', 'customer_group' => 'customer_group_id', 'segment' => 'segment_id', 'user' => 'user_id', 'channel' => 'channel_key'];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function target(array $data): array
    {
        $kind = (string) $data['target_kind'];
        $field = self::TARGET_FIELDS[$kind];

        $value = (string) $data[$field];
        $key = in_array($kind, self::TEXT_KINDS, true) ? substr(hash('sha256', $value), 0, self::HASH_LENGTH) : $value;

        return array_merge(self::keep($data, self::TARGET_FIELDS, $kind, 'target_key'), ['is_excluded' => (bool) ($data['is_excluded'] ?? false), 'target_key' => $kind.':'.$key]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function eligibility(array $data): array
    {
        $kind = (string) $data['eligibility_kind'];
        $field = self::ELIGIBILITY_FIELDS[$kind];

        return array_merge(self::keep($data, self::ELIGIBILITY_FIELDS, $kind, 'eligibility_key'), ['eligibility_key' => $kind.':'.$data[$field]]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $fields  kind => field
     * @return array<string, mixed> the row with every field of another kind emptied
     */
    private static function keep(array $data, array $fields, string $kind, string $keyField): array
    {
        $row = $data;
        unset($row[$keyField]);

        foreach ($fields as $other => $field) {
            $row[$field] = $other === $kind ? $data[$field] : null;
        }

        return $row;
    }
}
