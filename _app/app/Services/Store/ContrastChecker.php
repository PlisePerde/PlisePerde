<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * The WCAG 2.2 contrast of the colour pairs the storefront draws (config/design-contrast.php), resolved from the real tokens in a
 * theme (DS-32). Text needs 4.5:1 (7:1 in the high-contrast theme), large text 3:1 (4.5:1) and user interface parts 3:1.
 */
final readonly class ContrastChecker
{
    public const float AA_TEXT = 4.5;

    public const float AAA_TEXT = 7.0;

    public const float AA_LARGE = 3.0;

    public const float AAA_LARGE = 4.5;

    public const float AA_UI = 3.0;

    /** The WCAG relative-luminance formula: sRGB to linear light. */
    private const float LINEAR_THRESHOLD = 0.04045;

    private const float SRGB_SLOPE = 12.92;

    private const float SRGB_OFFSET = 0.055;

    private const float SRGB_SCALE = 1.055;

    private const float SRGB_GAMMA = 2.4;

    public function __construct(private DesignTokens $tokens) {}

    /** The contrast ratio of two sRGB colours, 1 to 21; a translucent foreground is composited on the background first. */
    public static function ratio(string $foreground, string $background, ColorResolver $resolver): float
    {
        $back = $resolver->resolve($background);
        $front = self::composite($resolver->resolve($foreground), $back);

        $lighter = max(self::luminance($front), self::luminance($back));
        $darker = min(self::luminance($front), self::luminance($back));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @return list<array{name: string, fg: string, bg: string, kind: string, used_by: string, ratio: float, required: float, level: string, pass: bool}>
     */
    public function report(string $theme = DesignTokens::THEME_DEFAULT): array
    {
        $values = $this->values($theme);
        $resolver = new ColorResolver($values);
        $rows = [];

        foreach ($this->pairs() as $pair) {
            $ratio = self::ratio('var('.$pair['fg'].')', 'var('.$pair['bg'].')', $resolver);
            $required = $this->required($pair['kind'], $theme);
            $rows[] = [...$pair, 'ratio' => $ratio, 'required' => $required, 'level' => $this->level($pair['kind'], $ratio), 'pass' => $ratio >= $required];
        }

        return $rows;
    }

    /** @return array{pass: int, fail: int} */
    public function summary(string $theme = DesignTokens::THEME_DEFAULT): array
    {
        $pass = count(array_filter($this->report($theme), static fn (array $row): bool => $row['pass']));

        return ['pass' => $pass, 'fail' => count($this->pairs()) - $pass];
    }

    /** @return array<string, string> every token's value in the theme: the declared value, replaced by the theme's override */
    public function values(string $theme): array
    {
        $values = $this->tokens->resolvable();

        return $theme === DesignTokens::THEME_HIGH_CONTRAST ? [...$values, ...$this->tokens->themeOverrides($theme)] : $values;
    }

    /** @return list<array{name: string, fg: string, bg: string, kind: string, used_by: string}> */
    public function pairs(): array
    {
        /** @var list<array{name: string, fg: string, bg: string, kind: string, used_by: string}> $pairs */
        $pairs = (array) config('design-contrast', []);

        return $pairs;
    }

    public function required(string $kind, string $theme): float
    {
        $strict = $theme === DesignTokens::THEME_HIGH_CONTRAST;

        return match ($kind) {
            'text' => $strict ? self::AAA_TEXT : self::AA_TEXT,
            'large' => $strict ? self::AAA_LARGE : self::AA_LARGE,
            default => self::AA_UI,
        };
    }

    /** The highest WCAG level the ratio reaches for the kind of pair: AAA, AA or fail (a UI part has AA only). */
    public function level(string $kind, float $ratio): string
    {
        [$aa, $aaa] = match ($kind) {
            'text' => [self::AA_TEXT, self::AAA_TEXT],
            'large' => [self::AA_LARGE, self::AAA_LARGE],
            default => [self::AA_UI, null],
        };

        return match (true) {
            $aaa !== null && $ratio >= $aaa => 'AAA',
            $ratio >= $aa => 'AA',
            default => 'fail',
        };
    }

    /**
     * @param  array{r: float, g: float, b: float, a: float}  $front
     * @param  array{r: float, g: float, b: float, a: float}  $back
     * @return array{r: float, g: float, b: float, a: float}
     */
    private static function composite(array $front, array $back): array
    {
        $alpha = $front['a'];

        return [
            'r' => $front['r'] * $alpha + $back['r'] * (1 - $alpha),
            'g' => $front['g'] * $alpha + $back['g'] * (1 - $alpha),
            'b' => $front['b'] * $alpha + $back['b'] * (1 - $alpha),
            'a' => 1.0,
        ];
    }

    /** @param  array{r: float, g: float, b: float, a: float}  $colour */
    private static function luminance(array $colour): float
    {
        $linear = array_map(static function (float $channel): float {
            $channel /= 255;

            return $channel <= self::LINEAR_THRESHOLD ? $channel / self::SRGB_SLOPE : (($channel + self::SRGB_OFFSET) / self::SRGB_SCALE) ** self::SRGB_GAMMA;
        }, [$colour['r'], $colour['g'], $colour['b']]);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
