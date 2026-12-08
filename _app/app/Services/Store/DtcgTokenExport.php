<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * Exports the design tokens as a Design Tokens (DTCG 2025.10) document (DS-30, DS-31): groups by family; `$type`, `$value` and
 * `$description` per token from the token metadata; aliases as `{group.key}` references; colours, dimensions and durations as
 * objects; the text roles again as composite `typography` tokens. `$extensions` carries tier, role, unit, the theme map and the
 * wider-screen values. What the format cannot express (a computed length, a viewport or character unit) is listed under the root
 * `$extensions` as plain CSS, beside the tokens the high-contrast theme changes.
 */
final readonly class DtcgTokenExport
{
    private const string TYPOGRAPHY = 'typography';

    /** The units a DTCG dimension may carry. */
    private const array DIMENSION_UNITS = ['px', 'rem'];

    public function __construct(private DesignTokens $tokens) {}

    /** The key of the vendor extensions. */
    public function vendor(): string
    {
        return config()->string('store.design_token_vendor');
    }

    /** @return array<string, array<string, mixed>> */
    public function document(): array
    {
        $catalogue = $this->tokens->catalogue();
        $resolver = new ColorResolver($this->tokens->resolvable());
        $document = [];
        $plain = [];

        foreach ($catalogue as $name => $entry) {
            if (! $this->expressible($entry)) {
                $plain[$name] = (string) $entry['value'];

                continue;
            }

            $document[$entry['family']][$this->key($name)] = $this->token($entry, $resolver);
        }

        $document[self::TYPOGRAPHY] = $this->typography($catalogue);
        $document['$extensions'] = [$this->vendor() => ['themes' => $this->themes($catalogue), 'css' => $plain]];

        return $document;
    }

    /** @param  array<string, mixed>  $entry */
    private function expressible(array $entry): bool
    {
        $value = (string) $entry['value'];

        if ($entry['type'] !== 'dimension' || $value === '0' || $this->alias($value) !== null) {
            return true;
        }

        return preg_match('/^-?\d*\.?\d+(?:px|rem|em)$/', $value) === 1;
    }

    /**
     * One composite token per text role (`--type-<role>-size` and its leading and weight).
     *
     * @param  array<string, array<string, mixed>>  $catalogue
     * @return array<string, array<string, mixed>>
     */
    private function typography(array $catalogue): array
    {
        $roles = [];

        foreach ($catalogue as $name => $entry) {
            if (preg_match('/^--type-([a-z-]+?)-size$/', $name, $match) !== 1) {
                continue;
            }

            $role = $match[1];
            $family = (string) ($entry['font'] ?? '--font-sans');
            $tracking = $entry['tracking'] ?? null;
            $em = $tracking === null ? 0.0 : (float) $this->resolved((string) $tracking, $catalogue);

            $roles[$role] = [
                '$type' => self::TYPOGRAPHY,
                '$value' => [
                    'fontFamily' => $this->reference($family),
                    'fontSize' => $this->reference($name),
                    'fontWeight' => $this->reference("--type-{$role}-weight"),
                    'letterSpacing' => ['value' => round($em * (float) $entry['value'], 4), 'unit' => 'rem'],
                    'lineHeight' => $this->reference("--type-{$role}-leading"),
                ],
                '$description' => 'The type-'.$role.' text role.',
            ];
        }

        return $roles;
    }

    /** @param  array<string, array<string, mixed>>  $catalogue */
    private function resolved(string $name, array $catalogue): string
    {
        $value = (string) $catalogue[$name]['value'];
        $reference = $this->tokens->alias($value);

        return $reference === null ? $value : $this->resolved($reference, $catalogue);
    }

    /**
     * The tokens that differ in a theme, in the same group and key layout as the main document.
     *
     * @param  array<string, array<string, mixed>>  $catalogue
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function themes(array $catalogue): array
    {
        $resolver = new ColorResolver($this->tokens->resolvable());
        $themes = [DesignTokens::THEME_HIGH_CONTRAST => []];

        foreach ($catalogue as $name => $entry) {
            if ($entry['themes'][DesignTokens::THEME_HIGH_CONTRAST] === $entry['themes'][DesignTokens::THEME_DEFAULT]) {
                continue;
            }

            $themed = [...$entry, 'value' => $entry['themes'][DesignTokens::THEME_HIGH_CONTRAST], 'reference' => $this->tokens->alias($entry['themes'][DesignTokens::THEME_HIGH_CONTRAST])];
            $token = $this->token($themed, $resolver);
            $themes[DesignTokens::THEME_HIGH_CONTRAST][$entry['family']][$this->key($name)] = ['$type' => $token['$type'], '$value' => $token['$value']];
        }

        return $themes;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function token(array $entry, ColorResolver $resolver): array
    {
        $type = (string) $entry['type'];
        $value = (string) $entry['value'];
        // DTCG has no em dimension: letter spacing in em is a plain number that names its CSS unit.
        $em = $type === 'dimension' && $entry['unit'] === 'em';
        $token = ['$type' => $em ? 'number' : $type, '$value' => $this->value($em ? 'number' : $type, $value, $resolver)];
        $token['$description'] = (string) ($entry['description'] ?? '');

        if (($entry['deprecated'] ?? null) !== null) {
            $token['$deprecated'] = (string) $entry['deprecated'];
        }

        $token['$extensions'] = [$this->vendor() => array_filter([
            'tier' => $entry['tier'],
            'role' => $entry['role'],
            'reference' => $entry['reference'] === null ? null : $this->reference((string) $entry['reference']),
            'unit' => $entry['unit'],
            'cssUnit' => $em ? 'em' : null,
            'cssValue' => $type === 'number' && str_contains($value, '/') ? $value : null,
            'themes' => array_map(fn (string $themed): string => $this->alias($themed) ?? $themed, (array) $entry['themes']),
            'responsive' => ($entry['responsive'] ?? []) === [] ? null : $entry['responsive'],
        ], static fn (mixed $part): bool => $part !== null)];

        return $token;
    }

    /** @return array<mixed>|float|int|string */
    private function value(string $type, string $value, ColorResolver $resolver): array|float|int|string
    {
        if (($alias = $this->alias($value)) !== null) {
            return $alias;
        }

        return match ($type) {
            'color' => $this->colour($resolver->resolve($value)),
            'dimension' => $this->dimension($value),
            'duration' => ['value' => $this->number(rtrim($value, 'ms')), 'unit' => 'ms'],
            'fontFamily' => array_map(static fn (string $family): string => trim($family, " \t\n\"'"), explode(',', $value)),
            'fontWeight' => (int) $value,
            'number' => $this->number((string) preg_replace('/(?:em|%)$/', '', $value)),
            'cubicBezier' => $this->bezier($value),
            'shadow' => $this->shadow($value, $resolver),
            default => $value,
        };
    }

    /** @return array{value: float|int, unit: string} */
    private function dimension(string $value): array
    {
        if (preg_match('/^(-?\d*\.?\d+)('.implode('|', self::DIMENSION_UNITS).')?$/', $value, $match) !== 1) {
            throw new \InvalidArgumentException('Not a design token dimension: '.$value);
        }

        return ['value' => $this->number($match[1]), 'unit' => $match[2] ?? 'px'];
    }

    /** A value that is exactly one `var(--x)` as a DTCG reference, or null. */
    private function alias(string $value): ?string
    {
        return preg_match('/^var\(\s*(--[a-z0-9-]+)\s*\)$/i', $value, $match) === 1 ? $this->reference($match[1]) : null;
    }

    private function reference(string $name): string
    {
        return '{'.$this->tokens->family($name).'.'.$this->key($name).'}';
    }

    private function key(string $name): string
    {
        $family = $this->tokens->family($name);

        return str_replace('--', '-', substr(ltrim($name, '-'), strlen($family) + 1));
    }

    private function number(string $value): float|int
    {
        if (preg_match('/^(\d+)\s*\/\s*(\d+)$/', $value, $ratio) === 1) {
            return round((int) $ratio[1] / (int) $ratio[2], 4);
        }

        return str_contains($value, '.') ? (float) $value : (int) $value;
    }

    /** @return array<string, mixed> */
    private function shadow(string $value, ColorResolver $resolver): array
    {
        if ($value === 'none' || preg_match('/^(-?[\d.]+(?:px)?)\s+(-?[\d.]+(?:px)?)\s+([\d.]+(?:px)?)(?:\s+(-?[\d.]+(?:px)?))?\s+(.+)$/', $value, $match) !== 1) {
            return $this->shadowParts($this->colour(['r' => 0.0, 'g' => 0.0, 'b' => 0.0, 'a' => 0.0]), '0', '0', '0', '0');
        }

        return $this->shadowParts($this->colour($resolver->resolve($match[5])), $match[1], $match[2], $match[3], $match[4] !== '' ? $match[4] : '0');
    }

    /**
     * @param  array<string, mixed>  $colour
     * @return array<string, mixed>
     */
    private function shadowParts(array $colour, string $x, string $y, string $blur, string $spread): array
    {
        return ['color' => $colour, 'offsetX' => $this->dimension($x), 'offsetY' => $this->dimension($y), 'blur' => $this->dimension($blur), 'spread' => $this->dimension($spread)];
    }

    /** @return list<float|int> */
    private function bezier(string $value): array
    {
        preg_match_all('/-?\d+(?:\.\d+)?/', $value, $numbers);

        return array_map(static fn (string $number): float|int => str_contains($number, '.') ? (float) $number : (int) $number, $numbers[0]);
    }

    /**
     * @param  array{r: float, g: float, b: float, a: float}  $colour
     * @return array{colorSpace: string, components: list<float>, alpha: float, hex: string}
     */
    private function colour(array $colour): array
    {
        return [
            'colorSpace' => 'srgb',
            'components' => array_map(static fn (float $channel): float => round($channel / 255, 4), [$colour['r'], $colour['g'], $colour['b']]),
            'alpha' => round($colour['a'], 4),
            'hex' => sprintf('#%02x%02x%02x', (int) round($colour['r']), (int) round($colour['g']), (int) round($colour['b'])),
        ];
    }
}
