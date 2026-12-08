<?php

declare(strict_types=1);

namespace App\Services\Store;

use InvalidArgumentException;

/**
 * Turns a design-token colour value into sRGB channels. It understands exactly the notations the stylesheets use: hex, rgb(), oklch(),
 * the keyword transparent, `color-mix(in oklab, <colour> <share>, transparent)` and `var(--token)` chains.
 */
final readonly class ColorResolver
{
    private const int MAX_DEPTH = 24;

    /** The sRGB transfer function (IEC 61966-2-1): linear segment threshold, slope, gamma, offset and scale. */
    private const float SRGB_THRESHOLD = 0.0031308;

    private const float SRGB_SLOPE = 12.92;

    private const float SRGB_GAMMA = 2.4;

    private const float SRGB_OFFSET = 0.055;

    private const float SRGB_SCALE = 1.055;

    /** @param array<string, string> $tokens every declared token, name => raw value */
    public function __construct(private array $tokens) {}

    /**
     * @return array{r: float, g: float, b: float, a: float} channels 0-255, alpha 0-1
     */
    public function resolve(string $value): array
    {
        return $this->parse($this->substitute($value, 0));
    }

    /** The value with every `var(--x)` replaced by what that token holds, as plain text. */
    public function substitute(string $value, int $depth): string
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('Token chain is circular or too deep: '.$value);
        }

        return (string) preg_replace_callback('/var\(\s*(--[a-z0-9-]+)\s*\)/i', function (array $match) use ($depth): string {
            $name = $match[1];

            if (! array_key_exists($name, $this->tokens)) {
                throw new InvalidArgumentException('Unresolved token '.$name);
            }

            return $this->substitute($this->tokens[$name], $depth + 1);
        }, $value);
    }

    /** @return array{r: float, g: float, b: float, a: float} */
    private function parse(string $value): array
    {
        $value = trim($value);

        return match (true) {
            $value === 'transparent' => ['r' => 0.0, 'g' => 0.0, 'b' => 0.0, 'a' => 0.0],
            str_starts_with($value, '#') => $this->hex($value),
            str_starts_with($value, 'rgb(') => $this->rgb($value),
            str_starts_with($value, 'oklch(') => $this->oklch($value),
            str_starts_with($value, 'color-mix(') => $this->mix($value),
            default => throw new InvalidArgumentException('Unsupported colour notation: '.$value),
        };
    }

    /** @return array{r: float, g: float, b: float, a: float} */
    private function hex(string $value): array
    {
        $digits = substr($value, 1);

        if (strlen($digits) === 3 || strlen($digits) === 4) {
            $digits = implode('', array_map(static fn (string $char): string => $char.$char, str_split($digits)));
        }

        if (! in_array(strlen($digits), [6, 8], true) || ! ctype_xdigit($digits)) {
            throw new InvalidArgumentException('Invalid hex colour: '.$value);
        }

        return [
            'r' => (float) hexdec(substr($digits, 0, 2)),
            'g' => (float) hexdec(substr($digits, 2, 2)),
            'b' => (float) hexdec(substr($digits, 4, 2)),
            'a' => strlen($digits) === 8 ? hexdec(substr($digits, 6, 2)) / 255 : 1.0,
        ];
    }

    /** @return array{r: float, g: float, b: float, a: float} */
    private function rgb(string $value): array
    {
        $inner = trim(substr($value, 4, -1));
        $parts = preg_split('/[\s,\/]+/', $inner) ?: [];

        if (count($parts) < 3) {
            throw new InvalidArgumentException('Invalid rgb(): '.$value);
        }

        return [
            'r' => (float) $parts[0],
            'g' => (float) $parts[1],
            'b' => (float) $parts[2],
            'a' => isset($parts[3]) ? $this->number($parts[3]) : 1.0,
        ];
    }

    /** @return array{r: float, g: float, b: float, a: float} */
    private function oklch(string $value): array
    {
        $parts = preg_split('/[\s\/]+/', trim(substr($value, 6, -1))) ?: [];

        if (count($parts) < 3) {
            throw new InvalidArgumentException('Invalid oklch(): '.$value);
        }

        $lightness = $this->number($parts[0]);
        $chroma = $this->number($parts[1]);
        $hue = deg2rad($parts[2] === 'none' ? 0.0 : (float) $parts[2]);
        $a = $chroma * cos($hue);
        $b = $chroma * sin($hue);

        $l = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        $linear = [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];

        [$red, $green, $blue] = array_map(static function (float $channel): float {
            $channel = min(1.0, max(0.0, $channel));

            return 255 * ($channel <= self::SRGB_THRESHOLD ? self::SRGB_SLOPE * $channel : self::SRGB_SCALE * ($channel ** (1 / self::SRGB_GAMMA)) - self::SRGB_OFFSET);
        }, $linear);

        return ['r' => $red, 'g' => $green, 'b' => $blue, 'a' => isset($parts[3]) ? $this->number($parts[3]) : 1.0];
    }

    /**
     * Only the form the stylesheets use: a colour mixed with transparent, which keeps the colour and scales its opacity.
     *
     * @return array{r: float, g: float, b: float, a: float}
     */
    private function mix(string $value): array
    {
        $arguments = $this->split(substr($value, 10, -1));

        if (count($arguments) !== 3 || trim($arguments[2]) !== 'transparent' || ! str_starts_with(trim($arguments[0]), 'in ')) {
            throw new InvalidArgumentException('Unsupported color-mix(): '.$value);
        }

        if (preg_match('/^(.*\S)\s+(calc\([^)]*\)|[\d.]+%)$/s', trim($arguments[1]), $match) !== 1) {
            throw new InvalidArgumentException('color-mix() needs a share: '.$value);
        }

        $colour = $this->parse($match[1]);
        $colour['a'] *= $this->share($match[2]);

        return $colour;
    }

    private function share(string $share): float
    {
        if (preg_match('/^calc\(\s*([\d.]+)\s*\*\s*100%\s*\)$/', $share, $calc) === 1) {
            return (float) $calc[1];
        }

        return (float) rtrim($share, '%') / 100;
    }

    /** @return list<string> the top-level comma separated parts */
    private function split(string $arguments): array
    {
        $parts = [];
        $depth = 0;
        $current = '';

        foreach (str_split($arguments) as $char) {
            $depth += $char === '(' ? 1 : ($char === ')' ? -1 : 0);

            if ($char === ',' && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        $parts[] = $current;

        return $parts;
    }

    private function number(string $value): float
    {
        return str_ends_with($value, '%') ? (float) rtrim($value, '%') / 100 : (float) $value;
    }
}
