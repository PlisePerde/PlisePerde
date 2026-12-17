<?php

declare(strict_types=1);

namespace App\Services\Pricing;

/**
 * The size drawing of the price map (spec 087, ADR-0826), drawn to scale like a technical drawing: the window hangs from its top left
 * corner, width to the right and drop downwards. The flat price area is the region under the curve width × height = flat area; the
 * size typed in is a solid rectangle, the size it is billed at a dashed one with a square at its corner. Only geometry lives here; the
 * view draws it and the pricing rule itself stays in the pricing path.
 *
 * @phpstan-type Drawing array{width: int, height: int, frame: array{x: float, y: float, width: float, height: float}, flat: string, curve: string, entered: array{width: float, height: float}, billed: array{width: float, height: float}, corner: array{x: float, y: float}, xTicks: list<array{at: float, label: int}>, yTicks: list<array{at: float, label: int}>, label: array{x: float, y: float}}
 */
final class PriceMapDrawing
{
    private const float PLOT_HEIGHT = 300.0;

    private const float PLOT_WIDTH = 220.0;

    private const float LEFT = 34.0;

    private const float TOP = 22.0;

    private const float MARGIN = 10.0;

    private const int TICK_CM = 50;

    private const int CURVE_POINTS = 32;

    /**
     * @return Drawing
     */
    public static function for(int $maxWidthCm, int $maxHeightCm, int $flatAreaCm2, int $widthCm, int $heightCm, int $billedWidthCm, int $billedHeightCm): array
    {
        $maxWidth = max(1, $maxWidthCm);
        $maxHeight = max(1, $maxHeightCm);
        $scale = min(self::PLOT_HEIGHT / $maxHeight, self::PLOT_WIDTH / $maxWidth);
        $x = static fn (float $cm): float => round(self::LEFT + min($cm, $maxWidth) * $scale, 1);
        $y = static fn (float $cm): float => round(self::TOP + min($cm, $maxHeight) * $scale, 1);
        $size = static fn (float $cm, int $max): float => round(min($cm, $max) * $scale, 1);

        return [
            'width' => (int) ceil(self::LEFT + $maxWidth * $scale + self::MARGIN),
            'height' => (int) ceil(self::TOP + $maxHeight * $scale + self::MARGIN),
            'frame' => ['x' => self::LEFT, 'y' => self::TOP, 'width' => $size($maxWidth, $maxWidth), 'height' => $size($maxHeight, $maxHeight)],
            'flat' => self::flat($maxWidth, $maxHeight, $flatAreaCm2, $x, $y),
            'curve' => self::curve($maxWidth, $maxHeight, $flatAreaCm2, $x, $y),
            'entered' => ['width' => $size($widthCm, $maxWidth), 'height' => $size($heightCm, $maxHeight)],
            'billed' => ['width' => $size($billedWidthCm, $maxWidth), 'height' => $size($billedHeightCm, $maxHeight)],
            'corner' => ['x' => $x($billedWidthCm), 'y' => $y($billedHeightCm)],
            'xTicks' => array_map(static fn (int $cm): array => ['at' => $x($cm), 'label' => $cm], range(0, $maxWidth, self::TICK_CM)),
            'yTicks' => array_map(static fn (int $cm): array => ['at' => $y($cm), 'label' => $cm], range(0, $maxHeight, self::TICK_CM)),
            'label' => ['x' => self::LEFT + 4.0, 'y' => self::TOP + 12.0],
        ];
    }

    /**
     * The flat price region: from the corner along the top edge, down the curve and back along the left edge.
     *
     * @param  \Closure(float): float  $x
     * @param  \Closure(float): float  $y
     */
    private static function flat(int $maxWidth, int $maxHeight, int $area, \Closure $x, \Closure $y): string
    {
        if ($area >= $maxWidth * $maxHeight) {
            return implode(' ', [$x(0).','.$y(0), $x($maxWidth).','.$y(0), $x($maxWidth).','.$y($maxHeight), $x(0).','.$y($maxHeight)]);
        }

        return implode(' ', [$x(0).','.$y(0), ...self::points($maxWidth, $maxHeight, $area, $x, $y), $x(0).','.$y($maxHeight)]);
    }

    /**
     * @param  \Closure(float): float  $x
     * @param  \Closure(float): float  $y
     */
    private static function curve(int $maxWidth, int $maxHeight, int $area, \Closure $x, \Closure $y): string
    {
        return $area >= $maxWidth * $maxHeight ? '' : implode(' ', array_slice(self::points($maxWidth, $maxHeight, $area, $x, $y), 1));
    }

    /**
     * The top right corner of the box, then the curve from the right edge to the bottom edge.
     *
     * @param  \Closure(float): float  $x
     * @param  \Closure(float): float  $y
     * @return list<string>
     */
    private static function points(int $maxWidth, int $maxHeight, int $area, \Closure $x, \Closure $y): array
    {
        $from = (float) $maxWidth;
        $to = max(1.0, $area / $maxHeight);
        $points = [$x($maxWidth).','.$y(0)];

        for ($step = 0; $step <= self::CURVE_POINTS; $step++) {
            $width = $from - ($from - $to) * $step / self::CURVE_POINTS;
            $points[] = $x($width).','.$y($area / $width);
        }

        return $points;
    }
}
