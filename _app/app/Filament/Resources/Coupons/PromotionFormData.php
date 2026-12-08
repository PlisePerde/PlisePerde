<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Data\Promotions\PromotionDraft;
use App\Enums\PromotionFxMode;
use App\Enums\PromotionPriceBasis;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\Promotion;
use App\Services\Promotions\PromotionAmounts;
use App\Services\Promotions\PromotionTitles;
use Illuminate\Support\Facades\DB;

/**
 * Translates the coupon and campaign form to the stored promotion and back: amounts are typed in major units and stored in minor
 * units, percents as basis points, areas in m² as mm²; fields of another discount type are emptied.
 */
final class PromotionFormData
{
    private const int HUNDREDTHS = 100;

    /** Decimals of an m² value that cover whole mm². */
    private const int AREA_SCALE = 6;

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDraft(array $data): PromotionDraft
    {
        $fxMode = PromotionFxMode::tryFrom((string) ($data['fixed_amount_fx_mode'] ?? ''));

        return new PromotionDraft(
            self::attributes($data, $fxMode),
            array_map(static fn (mixed $title): string => (string) $title, (array) ($data['titles'] ?? [])),
            $fxMode === PromotionFxMode::Explicit ? self::amountRows($data) : [],
        );
    }

    /**
     * What the form shows for a stored record, beside its plain columns.
     *
     * @return array<string, mixed>
     */
    public static function fromRecord(Promotion $record): array
    {
        $major = static fn (?int $minor): ?string => $minor === null ? null : MinorUnitInput::format($minor);

        return [
            'version' => $record->version,
            'titles' => app(PromotionTitles::class)->all($record->id),
            'amounts' => array_map(static fn (array $row): array => [
                'currency_code' => $row['currency_code'], 'amount' => $major($row['amount_minor']),
                'min_subtotal' => $major($row['min_subtotal_minor']), 'max_subtotal' => $major($row['max_subtotal_minor']),
            ], app(PromotionAmounts::class)->all($record->id)),
            'discount_percent' => $major($record->discount_bp),
            'fixed_amount' => $major($record->fixed_amount_minor),
            'min_subtotal' => $major($record->min_subtotal_minor),
            'max_subtotal' => $major($record->max_subtotal_minor),
            'min_area_m2' => self::squareMetres($record->min_area_mm2),
            'max_area_m2' => self::squareMetres($record->max_area_mm2),
            'get_discount_percent' => $major($record->get_discount_bp),
        ];
    }

    public static function firstCode(Promotion $record): string
    {
        return (string) DB::table('promotion_codes')->where('promotion_id', $record->id)->orderBy('id')->value('code_key');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function attributes(array $data, ?PromotionFxMode $fxMode): array
    {
        $type = (string) $data['discount_type'];
        $tiered = $type === 'percent' && (bool) ($data['is_tiered'] ?? false);
        $flatPercent = $type === 'percent' && ! $tiered;
        $buyXGetY = $type === 'buy_x_get_y';
        $includesDiscounted = (bool) ($data['includes_discounted_products'] ?? true);
        $carriers = array_values(array_map(strval(...), (array) ($data['free_shipping_carriers'] ?? [])));

        return [
            'discount_type' => $type,
            'discount_bp' => $flatPercent ? MinorUnitInput::parse((string) $data['discount_percent']) : null,
            'fixed_amount_minor' => $type === 'fixed_amount' ? MinorUnitInput::parse((string) $data['fixed_amount']) : null,
            'is_tiered' => $tiered,
            'tier_basis' => $tiered ? (string) ($data['tier_basis'] ?? 'quantity') : null,
            'buy_quantity' => $buyXGetY ? (int) $data['buy_quantity'] : null,
            'get_quantity' => $buyXGetY ? (int) $data['get_quantity'] : null,
            'get_discount_bp' => $buyXGetY ? MinorUnitInput::parse((string) ($data['get_discount_percent'] ?? self::HUNDREDTHS)) : null,
            'min_quantity' => self::whole($data['min_quantity'] ?? null),
            'min_subtotal_minor' => self::minor($data['min_subtotal'] ?? null),
            'max_subtotal_minor' => self::minor($data['max_subtotal'] ?? null),
            'max_quantity' => self::whole($data['max_quantity'] ?? null),
            'min_area_mm2' => self::squareMillimetres($data['min_area_m2'] ?? null),
            'max_area_mm2' => self::squareMillimetres($data['max_area_m2'] ?? null),
            'usage_limit' => $data['usage_limit'] ?? null,
            'per_customer_limit' => $data['per_customer_limit'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_combinable' => (bool) ($data['is_combinable'] ?? false),
            'is_combinable_with_group_discount' => (bool) ($data['is_combinable_with_group_discount'] ?? false),
            'includes_discounted_products' => $includesDiscounted,
            'price_basis' => $includesDiscounted ? (string) ($data['price_basis'] ?? PromotionPriceBasis::ListPrice->value) : PromotionPriceBasis::ListPrice->value,
            'includes_services' => (bool) ($data['includes_services'] ?? false),
            'members_only' => (bool) ($data['members_only'] ?? false),
            'fixed_amount_fx_mode' => $fxMode?->value,
            'free_shipping_carriers' => $type === 'free_shipping' && $carriers !== [] ? $carriers : null,
            'status' => $data['status'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{currency_code: string, amount_minor: int|null, min_subtotal_minor: int|null, max_subtotal_minor: int|null}>
     */
    private static function amountRows(array $data): array
    {
        $fixed = ($data['discount_type'] ?? null) === 'fixed_amount';

        return array_values(array_map(static fn (array $row): array => [
            'currency_code' => (string) $row['currency_code'],
            'amount_minor' => $fixed ? self::minor($row['amount'] ?? null) : null,
            'min_subtotal_minor' => self::minor($row['min_subtotal'] ?? null),
            'max_subtotal_minor' => self::minor($row['max_subtotal'] ?? null),
        ], (array) ($data['amounts'] ?? [])));
    }

    private static function minor(mixed $major): ?int
    {
        return $major === null || $major === '' ? null : MinorUnitInput::parse((string) $major);
    }

    private static function whole(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * Typed m² as whole mm², without floating point.
     */
    private static function squareMillimetres(mixed $squareMetres): ?int
    {
        if ($squareMetres === null || $squareMetres === '') {
            return null;
        }

        $text = str_replace(',', '.', trim((string) $squareMetres));
        assert(is_numeric($text));

        return (int) bcadd(bcmul($text, (string) config()->integer('pricing.square_metre_mm2'), self::AREA_SCALE), '0.5', 0);
    }

    private static function squareMetres(?int $squareMillimetres): ?string
    {
        if ($squareMillimetres === null) {
            return null;
        }

        return rtrim(rtrim(bcdiv((string) $squareMillimetres, (string) config()->integer('pricing.square_metre_mm2'), self::AREA_SCALE), '0'), '.');
    }
}
