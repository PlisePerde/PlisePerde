<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * The frame of every tile of a gallery group's photo mosaic (spec 095, design.md): 2 columns on a phone, 3 from md, 4 from lg. The
 * first photo is a 2x2 feature tile (on the end side when flipped); the last ones widen, or one becomes a second feature on the
 * other side, so that no row ends in a hole at any width. Every class is written out here, so Tailwind finds it (app.css @source).
 */
final class PhotoMosaicLayout
{
    /** @var array<string, int> breakpoint prefix => columns */
    private const array COLUMNS = ['' => 2, 'md:' => 3, 'lg:' => 4];

    /** @var array<string, int> breakpoint prefix => the share of the viewport one column takes, in vw */
    private const array COLUMN_VW = ['' => 50, 'md:' => 31, 'lg:' => 24];

    /** @var array<string, string> breakpoint prefix => media condition */
    private const array MEDIA = ['lg:' => '(min-width: 1024px)', 'md:' => '(min-width: 768px)'];

    private const array SPAN = [
        '' => [1 => 'col-span-1', 2 => 'col-span-2', 3 => 'col-span-3', 4 => 'col-span-4'],
        'md:' => [1 => 'md:col-span-1', 2 => 'md:col-span-2', 3 => 'md:col-span-3', 4 => 'md:col-span-4'],
        'lg:' => [1 => 'lg:col-span-1', 2 => 'lg:col-span-2', 3 => 'lg:col-span-3', 4 => 'lg:col-span-4'],
    ];

    private const array ROWS = [
        '' => [1 => 'row-span-1', 2 => 'row-span-2'],
        'md:' => [1 => 'md:row-span-1', 2 => 'md:row-span-2'],
        'lg:' => [1 => 'lg:row-span-1', 2 => 'lg:row-span-2'],
    ];

    private const array ASPECT = [
        '' => ['square' => 'aspect-square', 'wide' => 'aspect-[2/1]', 'strip' => 'aspect-[3/1]', 'row' => 'aspect-auto'],
        'md:' => ['square' => 'md:aspect-square', 'wide' => 'md:aspect-[2/1]', 'strip' => 'md:aspect-[3/1]', 'row' => 'md:aspect-auto'],
        'lg:' => ['square' => 'lg:aspect-square', 'wide' => 'lg:aspect-[2/1]', 'strip' => 'lg:aspect-[3/1]', 'row' => 'lg:aspect-auto'],
    ];

    private const array START = [
        '' => [0 => 'col-start-auto', 2 => 'col-start-2', 3 => 'col-start-3'],
        'md:' => [0 => 'md:col-start-auto', 2 => 'md:col-start-2', 3 => 'md:col-start-3'],
        'lg:' => [0 => 'lg:col-start-auto', 2 => 'lg:col-start-2', 3 => 'lg:col-start-3'],
    ];

    private const array SQUARE = ['span' => 1, 'rows' => 1, 'aspect' => 'square', 'start' => 0];

    /**
     * @return list<array{class: string, sizes: string}> one entry per photo, in order
     */
    public function tiles(int $total, bool $flip): array
    {
        $frames = [];

        foreach (self::COLUMNS as $prefix => $columns) {
            $frames[$prefix] = $this->frames($total, $columns, $flip);
        }

        $tiles = [];

        for ($i = 0; $i < $total; $i++) {
            $classes = [];
            $sizes = [];
            $previous = null;

            foreach (array_keys(self::COLUMNS) as $prefix) {
                $frame = $frames[$prefix][$i];

                // A breakpoint repeats nothing the smaller one already says.
                if ($frame !== $previous) {
                    $classes[] = self::SPAN[$prefix][$frame['span']];
                    $classes[] = self::ROWS[$prefix][$frame['rows']];
                    $classes[] = self::ASPECT[$prefix][$frame['aspect']];
                    $classes[] = self::START[$prefix][$frame['start']];
                }

                $previous = $frame;
                $sizes[$prefix] = $frame['span'] * self::COLUMN_VW[$prefix].'vw';
            }

            $tiles[] = ['class' => implode(' ', $classes), 'sizes' => $this->sizes($sizes)];
        }

        return $tiles;
    }

    /**
     * @return list<array{span: int, rows: int, aspect: string, start: int}>
     */
    private function frames(int $total, int $columns, bool $flip): array
    {
        $frames = array_fill(0, $total, self::SQUARE);

        if ($total === 1) {
            return [['span' => $columns, 'rows' => 1, 'aspect' => $columns === 2 ? 'square' : 'wide', 'start' => 0]];
        }

        $frames[0] = ['span' => 2, 'rows' => 2, 'aspect' => 'square', 'start' => $flip && $columns > 2 ? $columns - 1 : 0];
        // A tile that shares its row with a square takes the row's height ("row"); alone in its row it keeps a wide frame.
        if ($columns === 2 && ($total - 1) % 2 === 1) {
            $frames[$total - 1] = ['span' => 2, 'rows' => 1, 'aspect' => 'square', 'start' => 0];
        } elseif ($columns === 3) {
            $this->fillThree($frames, $total);
        } elseif ($columns === 4) {
            $this->fillFour($frames, $total, $flip);
        }

        return $frames;
    }

    /**
     * @param  list<array{span: int, rows: int, aspect: string, start: int}>  $frames
     */
    private function fillThree(array &$frames, int $total): void
    {
        $last = $total - 1;

        if ($total === 2) {
            $frames[$last] = ['span' => 1, 'rows' => 2, 'aspect' => 'row', 'start' => 0];
        } elseif ($total > 3 && $total % 3 === 1) {
            $frames[$last] = ['span' => 3, 'rows' => 1, 'aspect' => 'strip', 'start' => 0];
        } elseif ($total > 3 && $total % 3 === 2) {
            $frames[$last] = ['span' => 2, 'rows' => 1, 'aspect' => 'row', 'start' => 0];
        }
    }

    /**
     * @param  list<array{span: int, rows: int, aspect: string, start: int}>  $frames
     */
    private function fillFour(array &$frames, int $total, bool $flip): void
    {
        $last = $total - 1;
        $leftOver = ($total + 3) % 4;

        if ($total === 2) {
            $frames[$last] = ['span' => 2, 'rows' => 2, 'aspect' => 'square', 'start' => 0];
        } elseif ($total === 3) {
            $frames[1] = $frames[2] = ['span' => 2, 'rows' => 1, 'aspect' => 'row', 'start' => 0];
        } elseif ($leftOver === 3) {
            $frames[$last] = ['span' => 2, 'rows' => 1, 'aspect' => 'row', 'start' => 0];
        } elseif ($leftOver === 2) {
            $frames[$last - 1] = $frames[$last] = ['span' => 2, 'rows' => 1, 'aspect' => 'wide', 'start' => 0];
        } elseif ($leftOver === 1) {
            // One photo would sit alone: the first of the last five becomes a second feature on the other side, the four after it fill beside it.
            $frames[$total - 5] = ['span' => 2, 'rows' => 2, 'aspect' => 'square', 'start' => $flip ? 0 : 3];
        }
    }

    /**
     * @param  array<string, string>  $widths  breakpoint prefix => width
     */
    private function sizes(array $widths): string
    {
        $parts = [];

        foreach (self::MEDIA as $prefix => $media) {
            $parts[] = $media.' '.$widths[$prefix];
        }

        return implode(', ', [...$parts, $widths['']]);
    }
}
