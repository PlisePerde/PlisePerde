<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\MaterialUnit;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUnits;
use App\Services\Localization\ScaledDecimal;
use App\Services\Localization\TypedDecimal;
use App\ValueObjects\Dimensions;
use Closure;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Number;

/**
 * The shared quantity field of stock screens (STK-04). Stock is stored in integer base units (mm, mm², pieces), so every field
 * names its unit and, while the number is typed, what it reads as in metres or square metres.
 */
final class QuantityInput
{
    /**
     * A base-unit entry: the unit stands behind the field and the readable equivalent under it.
     *
     * @param  Closure  $unit  resolves to the material's unit (MaterialUnit, its value or null), with Filament's usual injections
     */
    public static function base(TextInput $field, Closure $unit, ?string $note = null): TextInput
    {
        return $field->live(debounce: 600)
            ->suffix(static fn (TextInput $component): ?string => self::unitName(self::unitOf($component->evaluate($unit))))
            ->helperText(static function (TextInput $component, mixed $state) use ($unit, $note): ?string {
                $resolved = self::unitOf($component->evaluate($unit));
                $readable = $resolved instanceof MaterialUnit && is_numeric($state) ? MaterialQuantity::format((int) $state, $resolved) : null;
                // A note that already names the same figure (the reserved quantity) is not repeated as an equivalent (B-013).
                $equivalent = $resolved instanceof MaterialUnit ? $readable === null ? self::conversionCue($resolved) : ($note !== null && str_contains($note, $readable) ? null : '= '.$readable) : (null);
                $text = trim($note.' '.$equivalent);

                return $text === '' ? null : $text;
            });
    }

    /**
     * What a base-unit field reads before anything is typed: the factor between the stored unit and the metre, so a square metre is never
     * typed as one (T2-SU-005). Pieces need none.
     */
    public static function conversionCue(MaterialUnit $unit): ?string
    {
        return match ($unit) {
            MaterialUnit::Millimetre => (string) __('quantity_input.cue_mm', ['factor' => Number::format(Dimensions::MM_PER_M, precision: 0, locale: 'tr')]),
            MaterialUnit::SquareMillimetre => (string) __('quantity_input.cue_mm2', ['factor' => Number::format(Dimensions::MM2_PER_M2, precision: 0, locale: 'tr')]),
            MaterialUnit::Piece => null,
        };
    }

    /**
     * An entry in the unit people buy in: metres, square metres or pieces, stored as base units without any float.
     *
     * @param  Closure  $unit  as in base()
     */
    public static function readable(TextInput $field, Closure $unit): TextInput
    {
        return $field->inputMode('decimal')
            ->suffix(static fn (TextInput $component): ?string => self::readableName(self::unitOf($component->evaluate($unit))))
            ->formatStateUsing(static fn (TextInput $component, mixed $state): ?string => is_numeric($state)
                ? ScaledDecimal::format((int) $state, self::scale(self::unitOf($component->evaluate($unit))), ',')
                : null)
            ->rule(static fn (TextInput $component): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($component, $unit): void {
                if (filled($value) && (self::toBase((string) $value, self::unitOf($component->evaluate($unit))) ?? 0) < 1) {
                    $fail((string) __('quantity_input.invalid'));
                }
            })
            ->dehydrateStateUsing(static fn (TextInput $component, mixed $state): ?int => filled($state) ? self::toBase((string) $state, self::unitOf($component->evaluate($unit))) : null);
    }

    public static function toBase(string $typed, ?MaterialUnit $unit): ?int
    {
        $decimal = TypedDecimal::normalise($typed);
        $scale = self::scale($unit);

        if ($decimal === null || ($scale === 0 && str_contains($decimal, '.'))) {
            return null;
        }

        return ScaledDecimal::parse($decimal, $scale);
    }

    public static function ofMaterial(mixed $materialId): ?MaterialUnit
    {
        return app(MaterialUnits::class)->of(is_numeric($materialId) ? (int) $materialId : null);
    }

    private static function unitOf(mixed $unit): ?MaterialUnit
    {
        return $unit instanceof MaterialUnit ? $unit : (is_string($unit) ? MaterialUnit::tryFrom($unit) : null);
    }

    /** Decimal places between the readable unit and the base unit. */
    private static function scale(?MaterialUnit $unit): int
    {
        return match ($unit) {
            MaterialUnit::Millimetre => strlen((string) Dimensions::MM_PER_M) - 1,
            MaterialUnit::SquareMillimetre => strlen((string) Dimensions::MM2_PER_M2) - 1,
            MaterialUnit::Piece, null => 0,
        };
    }

    private static function unitName(?MaterialUnit $unit): ?string
    {
        return $unit instanceof MaterialUnit ? (string) __('admin.materials.units.'.$unit->value) : null;
    }

    private static function readableName(?MaterialUnit $unit): ?string
    {
        return match ($unit) {
            MaterialUnit::Millimetre => 'm',
            MaterialUnit::SquareMillimetre => 'm²',
            MaterialUnit::Piece => (string) __('admin_operations.units.piece'),
            null => null,
        };
    }
}
