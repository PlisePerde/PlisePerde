<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Data\Measurement\ThreePointSizes;
use App\Models\Appointment;
use App\Services\Services\MeasuredLines;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * The width and height fields of the installation team's "enter measured sizes" form: one pair per made-to-measure line, with the customer's own
 * size beside it, and the optional three point measurement that fills them in (L-05). Only titles and sizes are read, never an
 * amount (HZM-37). Field names are `w_{line id}` and `h_{line id}`, and `wt_`, `wm_`, `wb_`, `hl_`, `hc_`, `hr_` for the points.
 */
final class MeasuredSizeFields
{
    /**
     * @return list<Section>
     */
    public static function for(Appointment $appointment): array
    {
        $sections = [];

        $maxMm = config()->integer('panel_limits.measurement.max_mm');

        foreach (app(MeasuredLines::class)->for($appointment) as $line) {
            $sections[] = Section::make((string) $line->product_title_snapshot)
                ->description((string) __('measurement.task.customer_size', ['width' => $line->width_mm, 'height' => $line->height_mm]))
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('w_'.$line->id)->label(__('measurement.task.width'))->numeric()->integer()->required()->minValue(1)->maxValue($maxMm)->suffix('mm'),
                    TextInput::make('h_'.$line->id)->label(__('measurement.task.height'))->numeric()->integer()->required()->minValue(1)->maxValue($maxMm)->suffix('mm'),
                    Section::make(__('measurement.task.three_points'))->description(__('measurement.task.three_points_hint'))->collapsible()->collapsed()->columns(3)->columnSpanFull()
                        ->schema(self::points((int) $line->id, $maxMm)),
                ]);
        }

        return $sections;
    }

    /**
     * Three fields per side; once all three of a side are typed, the size field takes the narrowest width or the longest height.
     *
     * @return list<TextInput>
     */
    private static function points(int $lineId, int $maxMm): array
    {
        $fields = [];

        foreach ([['w', ThreePointSizes::WIDTH], ['h', ThreePointSizes::HEIGHT]] as [$side, $points]) {
            $names = array_map(static fn (string $prefix): string => $prefix.'_'.$lineId, array_values($points));

            foreach ($names as $name) {
                $fields[] = TextInput::make($name)->label(__('measurement.task.points.'.substr($name, 0, 2)))->numeric()->integer()->minValue(1)->maxValue($maxMm)->suffix('mm')->live(onBlur: true)
                    ->afterStateUpdated(static function (Get $get, Set $set) use ($names, $side, $lineId): void {
                        $typed = array_values(array_filter(array_map(static fn (string $field): int => (int) $get($field), $names), static fn (int $value): bool => $value > 0));

                        if (count($typed) === count($names)) {
                            $set($side.'_'.$lineId, $side === 'w' ? min($typed) : max($typed));
                        }
                    });
            }
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, ThreePointSizes> order_item_id => points, only for lines where a point was typed
     */
    public static function pointsFrom(array $data): array
    {
        $points = [];

        foreach (array_keys(self::sizesFrom($data)) as $lineId) {
            $read = static function (array $columns) use ($data, $lineId): array {
                $values = [];

                foreach ($columns as $column => $prefix) {
                    if (filled($data[$prefix.'_'.$lineId] ?? null)) {
                        $values[$column] = (int) $data[$prefix.'_'.$lineId];
                    }
                }

                return $values;
            };
            $measured = new ThreePointSizes($read(ThreePointSizes::WIDTH), $read(ThreePointSizes::HEIGHT));

            if ($measured->width !== [] || $measured->height !== []) {
                $points[$lineId] = $measured;
            }
        }

        return $points;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{width_mm: int, height_mm: int}> order_item_id => size
     */
    public static function sizesFrom(array $data): array
    {
        $sizes = [];

        foreach ($data as $name => $value) {
            if (preg_match('/^w_(\d+)$/', (string) $name, $match) === 1) {
                $sizes[(int) $match[1]] = ['width_mm' => (int) $value, 'height_mm' => (int) ($data['h_'.$match[1]] ?? 0)];
            }
        }

        return $sizes;
    }
}
