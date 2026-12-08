<?php

declare(strict_types=1);

namespace App\Services\Legal;

/**
 * Line-by-line comparison of two plain legal texts (longest common subsequence): which lines stayed, which were added to the
 * newer text and which were removed from the older one. Legal texts are a few hundred lines, so the quadratic table is cheap.
 */
final class TextLineDiff
{
    public const string SAME = 'same';

    public const string ADDED = 'added';

    public const string REMOVED = 'removed';

    /**
     * @return list<array{type: string, text: string}> in reading order; a replaced line reads as removed, then added
     */
    public static function compare(string $older, string $newer): array
    {
        $a = self::lines($older);
        $b = self::lines($newer);
        $n = count($a);
        $m = count($b);
        $common = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $common[$i][$j] = $a[$i] === $b[$j] ? $common[$i + 1][$j + 1] + 1 : max($common[$i + 1][$j], $common[$i][$j + 1]);
            }
        }

        $rows = [];

        for ($i = 0, $j = 0; $i < $n || $j < $m;) {
            if ($i < $n && $j < $m && $a[$i] === $b[$j]) {
                $rows[] = ['type' => self::SAME, 'text' => $a[$i]];
                $i++;
                $j++;
            } elseif ($i < $n && ($j >= $m || $common[$i + 1][$j] >= $common[$i][$j + 1])) {
                $rows[] = ['type' => self::REMOVED, 'text' => $a[$i++]];
            } else {
                $rows[] = ['type' => self::ADDED, 'text' => $b[$j++]];
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map(rtrim(...), preg_split('/\R/u', $text) ?: []), static fn (string $line): bool => $line !== ''));
    }
}
