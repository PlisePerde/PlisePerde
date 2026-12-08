<?php

declare(strict_types=1);

namespace App\Services\Store;

use InvalidArgumentException;

/**
 * Checks a token catalogue (DesignTokens::catalogue()) for the mistakes that would only show up as a wrong colour in production:
 * missing or circular aliases, a type that does not fit its unit or value, a missing theme mapping, duplicate names, a component token
 * that names a primitive or a literal (tier violation) and a var() that points nowhere (DS-32).
 */
final class TokenValidator
{
    public const string MISSING_METADATA = 'missing-metadata';

    public const string MISSING_REFERENCE = 'missing-reference';

    public const string CIRCULAR_REFERENCE = 'circular-reference';

    public const string INVALID_TYPE_UNIT = 'invalid-type-unit';

    public const string INVALID_VALUE = 'invalid-value';

    public const string ALIAS_TYPE_MISMATCH = 'alias-type-mismatch';

    public const string MISSING_THEME = 'missing-theme';

    public const string THEME_MISMATCH = 'theme-mismatch';

    public const string DUPLICATE_NAME = 'duplicate-name';

    public const string RESPONSIVE_MISMATCH = 'responsive-mismatch';

    public const string TIER_VIOLATION = 'tier-violation';

    public const string UNRESOLVED_VAR = 'unresolved-var';

    /** The units each DTCG type may carry. */
    private const array UNITS = [
        'color' => ['none'],
        'dimension' => ['px', 'rem', 'em', 'ch', 'dvh', 'vw', '%'],
        'duration' => ['ms'],
        'cubicBezier' => ['none'],
        'number' => ['none'],
        'fontFamily' => ['none'],
        'fontWeight' => ['none'],
        'shadow' => ['none'],
        'string' => ['none'],
    ];

    private const array TIERS = ['primitive', 'semantic', 'component'];

    private const array THEMES = [DesignTokens::THEME_DEFAULT, DesignTokens::THEME_HIGH_CONTRAST];

    /** A value the browser computes: calc(), min(), max() or clamp(). */
    private const string COMPUTED = '/^(?:calc|min|max|clamp)\(.+\)$/s';

    /**
     * @param  array<string, array<string, mixed>>  $tokens  name => catalogue entry
     * @param  list<string>  $duplicates  names declared more than once
     * @return list<array{code: string, token: string, message: string}>
     */
    public function validate(array $tokens, array $duplicates = []): array
    {
        $issues = [];

        foreach (array_unique($duplicates) as $name) {
            $issues[] = $this->issue(self::DUPLICATE_NAME, $name, 'Declared more than once.');
        }

        foreach ($tokens as $name => $token) {
            array_push($issues, ...$this->metadata($name, $token), ...$this->references($name, $token, $tokens), ...$this->shape($name, $token, $tokens), ...$this->themes($name, $token), ...$this->responsive($name, $token), ...$this->tier($name, $token, $tokens), ...$this->resolution($name, $token, $tokens));
        }

        array_push($issues, ...$this->cycles($tokens));

        return $issues;
    }

    /**
     * The tokens that must be declared again in a nested theme scope: a custom property resolves where it is declared, so every token
     * whose alias chain reaches an overridden one is missing from the scope unless it appears in `$scope`.
     *
     * @param  array<string, array<string, mixed>>  $tokens
     * @param  array<string, string>  $overrides  the overridden tokens, name => value
     * @return list<string>
     */
    public function affected(array $tokens, array $overrides): array
    {
        $affected = array_keys($overrides);

        do {
            $grew = false;

            foreach ($tokens as $name => $token) {
                if (in_array($name, $affected, true)) {
                    continue;
                }

                if (array_intersect($this->referencesOf($token), $affected) !== []) {
                    $affected[] = $name;
                    $grew = true;
                }
            }
        } while ($grew);

        return array_values(array_diff($affected, array_keys($overrides)));
    }

    /**
     * @param  array<string, mixed>  $token
     * @return list<array{code: string, token: string, message: string}>
     */
    private function metadata(string $name, array $token): array
    {
        $issues = [];

        foreach (['type', 'unit', 'tier', 'role', 'description'] as $field) {
            if (! is_string($token[$field] ?? null) || trim((string) $token[$field]) === '') {
                $issues[] = $this->issue(self::MISSING_METADATA, $name, "No {$field} in config/design-tokens.php.");
            }
        }

        if (is_string($token['tier'] ?? null) && ! in_array($token['tier'], self::TIERS, true)) {
            $issues[] = $this->issue(self::TIER_VIOLATION, $name, 'Unknown tier '.$token['tier'].'.');
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $token
     * @param  array<string, array<string, mixed>>  $tokens
     * @return list<array{code: string, token: string, message: string}>
     */
    private function references(string $name, array $token, array $tokens): array
    {
        $issues = [];

        foreach ($this->referencesOf($token) as $reference) {
            if (! array_key_exists($reference, $tokens)) {
                $issues[] = $this->issue(self::MISSING_REFERENCE, $name, "Aliases {$reference}, which is not a token.");
            }
        }

        $alias = $this->pureAlias((string) ($token['value'] ?? ''));
        $target = $alias === null ? null : ($tokens[$alias] ?? null);

        if ($target !== null && is_string($token['type'] ?? null) && is_string($target['type'] ?? null) && $token['type'] !== $target['type']) {
            $issues[] = $this->issue(self::ALIAS_TYPE_MISMATCH, $name, "Type {$token['type']} aliases {$alias} of type {$target['type']}.");
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $token
     * @param  array<string, array<string, mixed>>  $tokens
     * @return list<array{code: string, token: string, message: string}>
     */
    private function shape(string $name, array $token, array $tokens): array
    {
        $type = $token['type'] ?? null;
        $unit = $token['unit'] ?? null;

        if (! is_string($type) || ! is_string($unit)) {
            return [];
        }

        if (! array_key_exists($type, self::UNITS)) {
            return [$this->issue(self::INVALID_TYPE_UNIT, $name, "Unknown type {$type}.")];
        }

        if (! in_array($unit, self::UNITS[$type], true)) {
            return [$this->issue(self::INVALID_TYPE_UNIT, $name, "Type {$type} cannot have unit {$unit}.")];
        }

        $value = (string) ($token['value'] ?? '');

        // A colour alias is followed down to a real colour; the other types only need their reference to exist.
        if (($type !== 'color' && $this->pureAlias($value) !== null) || $this->fits($type, $unit, $value, $tokens)) {
            return [];
        }

        return [$this->issue(self::INVALID_VALUE, $name, "Value '{$value}' is not a {$type} in {$unit}.")];
    }

    /**
     * @param  array<string, mixed>  $token
     * @return list<array{code: string, token: string, message: string}>
     */
    private function themes(string $name, array $token): array
    {
        $issues = [];
        $themes = is_array($token['themes'] ?? null) ? $token['themes'] : [];

        foreach (self::THEMES as $theme) {
            if (! is_string($themes[$theme] ?? null) || trim((string) $themes[$theme]) === '') {
                $issues[] = $this->issue(self::MISSING_THEME, $name, "No value for the {$theme} theme.");
            }
        }

        $declared = is_array($token['declared_themes'] ?? null) ? $token['declared_themes'] : null;

        if ($declared !== null && isset($themes[DesignTokens::THEME_DEFAULT], $themes[DesignTokens::THEME_HIGH_CONTRAST])) {
            $actual = $themes[DesignTokens::THEME_HIGH_CONTRAST] !== $themes[DesignTokens::THEME_DEFAULT] ? $themes[DesignTokens::THEME_HIGH_CONTRAST] : null;

            if (($declared[DesignTokens::THEME_HIGH_CONTRAST] ?? null) !== $actual) {
                $issues[] = $this->issue(self::THEME_MISMATCH, $name, 'The config and tokens-themes.css disagree on the high-contrast value.');
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, mixed>  $token
     * @return list<array{code: string, token: string, message: string}>
     */
    private function responsive(string $name, array $token): array
    {
        $actual = is_array($token['responsive'] ?? null) ? $token['responsive'] : [];
        $declared = is_array($token['declared_responsive'] ?? null) ? $token['declared_responsive'] : [];

        return $actual === $declared ? [] : [$this->issue(self::RESPONSIVE_MISMATCH, $name, 'The config and the stylesheet disagree on the values of wider screens.')];
    }

    /**
     * @param  array<string, mixed>  $token
     * @param  array<string, array<string, mixed>>  $tokens
     * @return list<array{code: string, token: string, message: string}>
     */
    private function tier(string $name, array $token, array $tokens): array
    {
        $tier = $token['tier'] ?? null;
        $references = $this->referencesOf($token);
        $issues = [];

        if ($tier === 'component' && $references === []) {
            $issues[] = $this->issue(self::TIER_VIOLATION, $name, 'A component token must alias a semantic token, not hold a literal value.');
        }

        $allowed = match ($tier) {
            'component' => ['semantic'],
            'semantic' => ['primitive', 'semantic'],
            'primitive' => ['primitive'],
            default => null,
        };

        foreach ($references as $reference) {
            $referenceTier = $tokens[$reference]['tier'] ?? null;

            if ($allowed !== null && is_string($referenceTier) && ! in_array($referenceTier, $allowed, true)) {
                $issues[] = $this->issue(self::TIER_VIOLATION, $name, "A {$tier} token cannot alias the {$referenceTier} token {$reference}.");
            }
        }

        return $issues;
    }

    /**
     * Every theme value of a colour must resolve down to a real colour, so a stray var() or notation is caught here.
     *
     * @param  array<string, mixed>  $token
     * @param  array<string, array<string, mixed>>  $tokens
     * @return list<array{code: string, token: string, message: string}>
     */
    private function resolution(string $name, array $token, array $tokens): array
    {
        $themes = is_array($token['themes'] ?? null) ? $token['themes'] : [];
        $issues = [];

        foreach ($themes as $theme => $value) {
            foreach ($this->varsIn((string) $value) as $reference) {
                if (! array_key_exists($reference, $tokens)) {
                    $issues[] = $this->issue(self::UNRESOLVED_VAR, $name, "var({$reference}) in the {$theme} theme points to no token.");
                }
            }

            if (($token['type'] ?? null) === 'color' && ! $this->isColor((string) $value, $tokens, (string) $theme)) {
                $issues[] = $this->issue(self::INVALID_VALUE, $name, "The {$theme} theme value does not resolve to a colour.");
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, array<string, mixed>>  $tokens
     * @return list<array{code: string, token: string, message: string}>
     */
    private function cycles(array $tokens): array
    {
        $issues = [];

        foreach (array_keys($tokens) as $name) {
            if ($this->reaches($name, $name, $tokens, [])) {
                $issues[] = $this->issue(self::CIRCULAR_REFERENCE, $name, 'Its alias chain leads back to itself.');
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, array<string, mixed>>  $tokens
     * @param  list<string>  $seen
     */
    private function reaches(string $from, string $target, array $tokens, array $seen): bool
    {
        foreach ($this->referencesOf($tokens[$from] ?? []) as $reference) {
            if ($reference === $target) {
                return true;
            }

            if (in_array($reference, $seen, true) || ! array_key_exists($reference, $tokens)) {
                continue;
            }

            if ($this->reaches($reference, $target, $tokens, [...$seen, $reference])) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<string, array<string, mixed>>  $tokens */
    private function fits(string $type, string $unit, string $value, array $tokens): bool
    {
        return match ($type) {
            'color' => $this->isColor($value, $tokens),
            'dimension' => $value === '0' || preg_match(self::COMPUTED, $value) === 1 || preg_match('/^-?\d*\.?\d+'.preg_quote($unit, '/').'$/', $value) === 1,
            'duration' => preg_match('/^\d+ms$/', $value) === 1,
            'cubicBezier' => preg_match('/^cubic-bezier\(\s*-?[\d.]+(?:\s*,\s*-?[\d.]+){3}\s*\)$/', $value) === 1,
            'number' => preg_match('/^-?\d*\.?\d+(?:\s*\/\s*\d+)?$/', $value) === 1,
            'fontWeight' => preg_match('/^[1-9]00$/', $value) === 1,
            'fontFamily', 'string' => trim($value) !== '',
            'shadow' => $value === 'none' || preg_match('/\d+px/', $value) === 1,
            default => false,
        };
    }

    /** @param  array<string, array<string, mixed>>  $tokens */
    private function isColor(string $value, array $tokens, string $theme = DesignTokens::THEME_DEFAULT): bool
    {
        $raw = array_map(static fn (array $token): string => (string) ($token['themes'][$theme] ?? $token['value'] ?? ''), $tokens);

        try {
            new ColorResolver($raw)->resolve($value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $token
     * @return list<string>
     */
    private function referencesOf(array $token): array
    {
        return $this->varsIn((string) ($token['value'] ?? ''));
    }

    /** @return list<string> */
    private function varsIn(string $value): array
    {
        preg_match_all('/var\(\s*(--[a-z0-9-]+)/i', $value, $matches);

        return array_values(array_unique($matches[1]));
    }

    private function pureAlias(string $value): ?string
    {
        return preg_match('/^var\(\s*(--[a-z0-9-]+)\s*\)$/i', $value, $match) === 1 ? $match[1] : null;
    }

    /** @return array{code: string, token: string, message: string} */
    private function issue(string $code, string $token, string $message): array
    {
        return ['code' => $code, 'token' => $token, 'message' => $message];
    }
}
