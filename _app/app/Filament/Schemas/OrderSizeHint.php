<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Data\Pricing\SizeLimits;
use App\Models\Product;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\BillableSizeResolver;
use App\Services\Pricing\EffectiveSizeLimits;
use Filament\Schemas\Components\Utilities\Get;

/**
 * What is said under a width or height of a staff order line (G-08): the allowed range, the typed size in millimetres, the
 * rounded size that is priced, and a warning when it is outside the range.
 */
final class OrderSizeHint
{
    public static function range(Get $get, string $side): ?string
    {
        $limits = self::limits($get);

        if (! $limits instanceof SizeLimits) {
            return null;
        }

        [$minimum, $maximum] = $side === 'width' ? [$limits->minWidthMm, $limits->maxWidthMm] : [$limits->minHeightMm, $limits->maxHeightMm];

        if ($minimum === null || $maximum === null) {
            return $minimum === null && $maximum === null ? null : (string) __('order_ops.size.range', ['min' => $minimum ?? '—', 'max' => $maximum ?? '—']);
        }

        // The field is typed in centimetres, so the limits (stored in millimetres) are said in centimetres too.
        return app(SizeFormatter::class)->centimetreRange($minimum, $maximum, app()->getLocale());
    }

    /**
     * "1200 mm × 1500 mm · fiyatlanan 1200 × 1500", once both sides are typed.
     */
    public static function echo(Get $get): ?string
    {
        $product = self::product($get);
        $width = OrderLineFields::millimetres($get('width_cm'));
        $height = OrderLineFields::millimetres($get('height_cm'));

        if (! $product instanceof Product || $width === null || $height === null || $width < 1 || $height < 1) {
            return null;
        }

        $billed = app(BillableSizeResolver::class)->resolve($product, $width, $height);

        return (string) __('order_ops.size.echo', ['width' => $width, 'height' => $height, 'billed_width' => $billed->widthMm, 'billed_height' => $billed->heightMm]);
    }

    public static function warning(Get $get, string $side): ?string
    {
        $limits = self::limits($get);
        $typed = OrderLineFields::millimetres($get($side.'_cm'));

        if (! $limits instanceof SizeLimits || $typed === null) {
            return null;
        }

        [$minimum, $maximum] = $side === 'width' ? [$limits->minWidthMm, $limits->maxWidthMm] : [$limits->minHeightMm, $limits->maxHeightMm];

        return ($minimum !== null && $typed < $minimum) || ($maximum !== null && $typed > $maximum) ? (string) __('order_ops.size.outside') : null;
    }

    private static function limits(Get $get): ?SizeLimits
    {
        $product = self::product($get);

        return $product instanceof Product ? app(EffectiveSizeLimits::class)->for($product, array_values(array_filter(array_map(intval(...), (array) $get('options'))))) : null;
    }

    private static function product(Get $get): ?Product
    {
        $id = (int) $get('product_id');

        return $id > 0 ? Product::query()->find($id) : null;
    }
}
