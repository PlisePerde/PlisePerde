<?php

declare(strict_types=1);

namespace App\Data\Measurement;

use stdClass;

/**
 * The three point measurement of an opening for one line (L-05, ADR 0321): width at the top, middle and bottom, height left,
 * centre and right. A side is measured at all three points or not at all. For a blind fitted inside the opening the size that
 * counts is the narrowest width, so it still goes in everywhere, and the longest height, so it leaves no gap.
 */
final readonly class ThreePointSizes
{
    /** Stored column => form field prefix, per side. */
    public const array WIDTH = ['team_width_top_mm' => 'wt', 'team_width_middle_mm' => 'wm', 'team_width_bottom_mm' => 'wb'];

    public const array HEIGHT = ['team_height_left_mm' => 'hl', 'team_height_center_mm' => 'hc', 'team_height_right_mm' => 'hr'];

    /**
     * @param  array<string, int>  $width  stored column => millimetres; empty when the side was not measured at three points
     * @param  array<string, int>  $height
     */
    public function __construct(public array $width, public array $height) {}

    /** The points stored with one review line; null when none were measured. */
    public static function fromRow(stdClass $row): ?self
    {
        $read = static function (array $columns) use ($row): array {
            $values = [];

            foreach (array_keys($columns) as $column) {
                if (isset($row->{$column})) {
                    $values[$column] = (int) $row->{$column};
                }
            }

            return $values;
        };
        $points = new self($read(self::WIDTH), $read(self::HEIGHT));

        return $points->width === [] && $points->height === [] ? null : $points;
    }

    /** The side was started but not finished. */
    public function isIncomplete(): bool
    {
        return ! in_array(count($this->width), [0, count(self::WIDTH)], true) || ! in_array(count($this->height), [0, count(self::HEIGHT)], true);
    }

    public function agreesWith(int $widthMm, int $heightMm): bool
    {
        return ($this->width === [] || min($this->width) === $widthMm) && ($this->height === [] || max($this->height) === $heightMm);
    }

    public function isPositive(): bool
    {
        return array_all([...$this->width, ...$this->height], static fn (int $value): bool => $value > 0);
    }

    /**
     * @return array<string, int|null> every stored column
     */
    public function columns(): array
    {
        return [...array_map(static fn (): ?int => null, self::WIDTH), ...array_map(static fn (): ?int => null, self::HEIGHT), ...$this->width, ...$this->height];
    }
}
