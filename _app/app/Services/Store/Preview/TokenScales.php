<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

use App\Services\Store\DesignTokens;
use RuntimeException;

/**
 * The scales the styleguide prints, derived from the tokens so no size is written down a second time.
 */
final class TokenScales
{
    private const string TYPE_STYLESHEET = 'css/store/tokens-type.css';

    private const string TAILWIND_THEME = 'node_modules/tailwindcss/theme.css';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $catalogue = null;

    public function __construct(private readonly DesignTokens $tokens) {}

    /**
     * Every text role with the pixel values its tokens give.
     *
     * @return list<array{role: string, class: string, size: float, line: float, weight: int}>
     */
    public function typeRoles(): array
    {
        $roles = [];

        foreach (array_keys($this->catalogue()) as $name) {
            if (preg_match('/^--type-([a-z-]+)-size$/', $name, $match) !== 1) {
                continue;
            }

            $role = $match[1];
            $size = $this->pixels($this->value($name));

            $roles[] = [
                'role' => $role,
                'class' => 'type-'.$role,
                'size' => $size,
                'line' => round($size * (float) $this->value('--type-'.$role.'-leading'), 1),
                'weight' => (int) $this->value('--type-'.$role.'-weight'),
            ];
        }

        return $roles;
    }

    /**
     * The earlier class names and the role each one repeats, read from their `@utility` blocks.
     *
     * @return array<string, string> class => role class
     */
    public function typeAliases(): array
    {
        $path = resource_path(self::TYPE_STYLESHEET);

        if (! is_file($path)) {
            throw new RuntimeException('Stylesheet not found: '.$path);
        }

        $css = (string) file_get_contents($path);
        preg_match_all('/@utility\s+((?:heading|text)-[a-z-]+)\s*\{/', $css, $matches);
        $aliases = [];

        foreach ($matches[1] as $class) {
            $body = $this->tokens->blocks($css, '@utility\s+'.preg_quote($class, '/').'(?![a-z-])')[0] ?? '';

            if (preg_match('/font-size:\s*var\(--type-([a-z-]+)-size\)/', $body, $role) === 1) {
                $aliases[$class] = 'type-'.$role[1];
            }
        }

        return $aliases;
    }

    /**
     * The spacing roles and sizes, with the value they take on wider screens.
     *
     * @return list<array{name: string, value: string, wider: string, description: string}>
     */
    public function spacingRoles(): array
    {
        return array_map(fn (array $entry): array => [
            'name' => $entry['name'],
            'value' => $this->label($entry['value']),
            'wider' => $this->wider($entry['responsive']),
            'description' => (string) $entry['description'],
        ], $this->family('--spacing-'));
    }

    /** @param  array<string, string>  $responsive  breakpoint => value */
    private function wider(array $responsive): string
    {
        $steps = [];

        foreach ($responsive as $width => $value) {
            $steps[] = $this->label($value).' from '.$this->label((string) $width);
        }

        return implode(', ', $steps);
    }

    /** @return list<array{name: string, suffix: string, value: string, description: string}> */
    public function scale(string $prefix): array
    {
        return array_map(fn (array $entry): array => [
            'name' => $entry['name'],
            'suffix' => substr($entry['name'], strlen($prefix)),
            'value' => $this->label($entry['value']),
            'description' => (string) $entry['description'],
        ], $this->family($prefix));
    }

    /** The pixels of one step of the base spacing scale. */
    public function spacingUnit(): float
    {
        $path = base_path(self::TAILWIND_THEME);
        $theme = is_file($path) ? (string) file_get_contents($path) : '';

        if (preg_match('/--spacing:\s*([\d.]+rem)\s*;/', $theme, $match) !== 1) {
            throw new RuntimeException('The base spacing step is missing from the Tailwind theme.');
        }

        return $this->pixels($match[1]);
    }

    /** A value for people: pixels for lengths, percent for fractions below one, anything else as written. */
    public function label(string $value): string
    {
        if (preg_match('/^[\d.]+rem$/', $value) === 1) {
            return $this->pixels($value).'px';
        }

        if (preg_match('/^0?\.\d+$/', $value) === 1) {
            return round((float) $value * 100, 1).'%';
        }

        return $value;
    }

    private function pixels(string $rem): float
    {
        return round((float) $rem * (str_ends_with($rem, 'rem') ? 16 : 1), 2);
    }

    private function value(string $name): string
    {
        $entry = $this->catalogue()[$name] ?? throw new RuntimeException('Unknown design token: '.$name);

        return (string) $entry['value'];
    }

    /** @return list<array<string, mixed>> */
    private function family(string $prefix): array
    {
        return array_values(array_filter($this->catalogue(), static fn (array $entry): bool => str_starts_with($entry['name'], $prefix)));
    }

    /** @return array<string, array<string, mixed>> */
    private function catalogue(): array
    {
        return $this->catalogue ??= $this->tokens->catalogue();
    }
}
