<?php

declare(strict_types=1);

namespace App\Services\Store;

use RuntimeException;

/**
 * The design tokens of the storefront. The `@theme` blocks of the stylesheets are the authority for every VALUE, so the styleguide
 * can never show a value the stylesheet does not have; `config/design-tokens.php` is the authority for the METADATA (type, unit,
 * tier, role, description, theme mapping). The two are merged here and checked against each other by TokenValidator (DS-31).
 */
final class DesignTokens
{
    public const string THEME_DEFAULT = 'default';

    public const string THEME_HIGH_CONTRAST = 'high-contrast';

    /** Stylesheets whose `@theme` blocks hold tokens, relative to `resources/css`; every `store/tokens-*.css` is added. */
    private const array SOURCES = ['app.css', 'store/shell.css'];

    private const string THEMES_FILE = 'store/tokens-themes.css';

    /** @var array<string, string>|null */
    private ?array $declared = null;

    /** @var array<string, string>|null */
    private ?array $external = null;

    /** @var array<string, array<string, string>>|null */
    private ?array $responsive = null;

    /**
     * Every token grouped by its family (the name up to the first dash after the leading `--`).
     *
     * @return array<string, array<string, string>>
     */
    public function grouped(): array
    {
        $groups = [];

        foreach ($this->all() as $name => $value) {
            $groups[$this->family($name)][$name] = $value;
        }

        ksort($groups);

        return $groups;
    }

    /**
     * @return array<string, string> token name => declared value, in file order
     */
    public function all(): array
    {
        if ($this->declared !== null) {
            return $this->declared;
        }

        $tokens = [];

        foreach ($this->sources() as $file) {
            foreach ($this->themeBlocks($this->stylesheet($file)) as $block) {
                $tokens = [...$tokens, ...$this->declarations($block)];
            }
        }

        if ($tokens === []) {
            throw new RuntimeException('No design token was found in the @theme blocks of the stylesheets.');
        }

        return $this->declared = $tokens;
    }

    /** @return list<string> names declared in more than one `@theme` block of the sources */
    public function duplicates(): array
    {
        $count = [];

        foreach ($this->sources() as $file) {
            foreach ($this->themeBlocks($this->stylesheet($file)) as $block) {
                foreach (array_keys($this->declarations($block)) as $name) {
                    $count[$name] = ($count[$name] ?? 0) + 1;
                }
            }
        }

        return array_keys(array_filter($count, static fn (int $times): bool => $times > 1));
    }

    /**
     * The Tailwind primitives the declared tokens reach (the neutral palette, white, black): they live in Tailwind's own theme file.
     *
     * @return array<string, string>
     */
    public function external(): array
    {
        if ($this->external !== null) {
            return $this->external;
        }

        $path = base_path('node_modules/tailwindcss/theme.css');

        if (! is_file($path)) {
            throw new RuntimeException('The Tailwind theme file is missing ('.$path.'); run npm ci before reading the design tokens.');
        }

        $theme = (string) file_get_contents($path);
        preg_match_all('/(--color-(?:neutral-\d+|white|black)):\s*([^;]+);/', $theme, $matches, PREG_SET_ORDER);

        $provided = [];

        foreach ($matches as $match) {
            $provided[$match[1]] = trim($match[2]);
        }

        $referenced = [];

        foreach ($this->all() as $value) {
            foreach ($this->references($value) as $name) {
                if (! array_key_exists($name, $this->all()) && array_key_exists($name, $provided)) {
                    $referenced[$name] = $provided[$name];
                }
            }
        }

        return $this->external = $referenced;
    }

    /** @return array<string, string> the declared tokens and the Tailwind primitives they reach */
    public function resolvable(): array
    {
        return [...$this->external(), ...$this->all()];
    }

    /**
     * @return array<string, array<string, mixed>> name => metadata of `config/design-tokens.php`
     */
    public function metadata(): array
    {
        /** @var array<string, array<string, mixed>> $metadata */
        $metadata = (array) config('design-tokens', []);

        return $metadata;
    }

    /**
     * The tokens that the high-contrast theme changes, as the stylesheet states them (the `prefers-contrast: more` rule).
     *
     * @return array<string, string>
     */
    public function themeOverrides(string $theme = self::THEME_HIGH_CONTRAST): array
    {
        if ($theme !== self::THEME_HIGH_CONTRAST) {
            return [];
        }

        $overrides = [];

        foreach ($this->blocks($this->stylesheet(self::THEMES_FILE), '@media\s*\(prefers-contrast:\s*more\)') as $media) {
            foreach ($this->blocks($media, ':root') as $root) {
                $overrides = [...$overrides, ...$this->declarations($root)];
            }
        }

        return $this->required($overrides, 'the prefers-contrast rule');
    }

    /**
     * Every declaration of the explicit `[data-theme='high-contrast']` scope: the overrides plus the tokens that must be declared
     * again there, because a custom property resolves where it is declared and a nested scope would otherwise keep the page's values.
     *
     * @return array<string, string>
     */
    public function themeScope(string $theme = self::THEME_HIGH_CONTRAST): array
    {
        if ($theme !== self::THEME_HIGH_CONTRAST) {
            return [];
        }

        $scope = [];

        foreach ($this->blocks($this->stylesheet(self::THEMES_FILE), '\[data-theme=\''.preg_quote($theme, '/').'\'\]') as $block) {
            $scope = [...$scope, ...$this->declarations($block)];
        }

        return $this->required($scope, 'the data-theme scope');
    }

    /**
     * The values a token takes on wider screens, read from the `@media (width >= …) { :root { … } }` rules beside the theme blocks.
     *
     * @return array<string, array<string, string>> token name => breakpoint => value
     */
    public function responsive(): array
    {
        if ($this->responsive !== null) {
            return $this->responsive;
        }

        $responsive = [];

        foreach ($this->sources() as $file) {
            $css = $this->stylesheet($file);
            preg_match_all('/@media\s*\(width\s*>=\s*([\d.]+rem)\)/', $css, $queries);

            foreach (array_unique($queries[1]) as $width) {
                foreach ($this->blocks($css, '@media\s*\(width\s*>=\s*'.preg_quote($width, '/').'\)') as $media) {
                    foreach ($this->blocks($media, ':root') as $root) {
                        foreach ($this->declarations($root) as $name => $value) {
                            $responsive[$name][$width] = $value;
                        }
                    }
                }
            }
        }

        return $this->responsive = $responsive;
    }

    /**
     * The bodies of the blocks a selector or at-rule opens. Braces are counted, so the formatting of the file does not matter.
     *
     * @return list<string>
     */
    public function blocks(string $css, string $headerPattern): array
    {
        $css = $this->uncommented($css);
        preg_match_all('/'.$headerPattern.'\s*\{/', $css, $headers, PREG_OFFSET_CAPTURE);
        $bodies = [];

        foreach ($headers[0] as [$header, $offset]) {
            $start = $offset + strlen($header);
            $depth = 1;

            for ($index = $start, $length = strlen($css); $index < $length && $depth > 0; $index++) {
                $depth += match ($css[$index]) {
                    '{' => 1,
                    '}' => -1,
                    default => 0,
                };
            }

            if ($depth !== 0) {
                throw new RuntimeException('A block of the stylesheet is not closed: '.$header);
            }

            $bodies[] = substr($css, $start, $index - $start - 1);
        }

        return $bodies;
    }

    /**
     * The merged catalogue: value from the stylesheet, metadata from the config, the theme map and the alias derived from the value.
     *
     * @return array<string, array<string, mixed>>
     */
    public function catalogue(): array
    {
        $metadata = $this->metadata();
        $overrides = $this->themeOverrides();
        $responsive = $this->responsive();
        $catalogue = [];

        foreach ($this->resolvable() as $name => $value) {
            $entry = $metadata[$name] ?? [];
            $catalogue[$name] = [
                'name' => $name,
                'family' => $this->family($name),
                'value' => $value,
                'type' => $entry['type'] ?? null,
                'unit' => $entry['unit'] ?? null,
                'tier' => $entry['tier'] ?? null,
                'role' => $entry['role'] ?? null,
                'description' => $entry['description'] ?? null,
                'reference' => $this->alias($value),
                'themes' => [
                    self::THEME_DEFAULT => $value,
                    self::THEME_HIGH_CONTRAST => $overrides[$name] ?? $value,
                ],
                'declared_themes' => $entry['themes'] ?? [],
                'responsive' => $responsive[$name] ?? [],
                'declared_responsive' => $entry['responsive'] ?? [],
                'deprecated' => $entry['deprecated'] ?? null,
                'font' => $entry['font'] ?? null,
                'tracking' => $entry['tracking'] ?? null,
            ];
        }

        return $catalogue;
    }

    /** The token a value aliases (the first `var()` in it), or null for a literal. */
    public function alias(string $value): ?string
    {
        return $this->references($value)[0] ?? null;
    }

    /** @return list<string> every `var(--x)` name in a value, in order */
    public function references(string $value): array
    {
        preg_match_all('/var\(\s*(--[a-z0-9-]+)/i', $value, $matches);

        return $matches[1];
    }

    public function family(string $name): string
    {
        return explode('-', ltrim($name, '-'))[0];
    }

    /** @return list<string> */
    private function sources(): array
    {
        $generated = array_map(static fn (string $path): string => 'store/'.basename($path), glob(resource_path('css/store/tokens-*.css')) ?: []);
        sort($generated);

        return [...self::SOURCES, ...array_values(array_filter($generated, static fn (string $file): bool => $file !== self::THEMES_FILE))];
    }

    /** @return list<string> the bodies of the `@theme` blocks of a stylesheet */
    private function themeBlocks(string $css): array
    {
        return $this->blocks($css, '@theme(?:\s+(?:static|inline))?');
    }

    /** The stylesheet without its comments; quoted strings are kept, so a glob such as '../views/**' opens no comment. */
    private function uncommented(string $css): string
    {
        return (string) preg_replace('#("[^"\n]*"|\'[^\'\n]*\')|/\*.*?\*/#s', '$1', $css);
    }

    /**
     * @param  array<string, string>  $declarations
     * @return array<string, string>
     */
    private function required(array $declarations, string $source): array
    {
        if ($declarations === []) {
            throw new RuntimeException('No token override was found in '.$source.' of '.self::THEMES_FILE.'.');
        }

        return $declarations;
    }

    private function stylesheet(string $file): string
    {
        $path = resource_path('css/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException('Stylesheet not found: '.$path);
        }

        return (string) file_get_contents($path);
    }

    /** @return array<string, string> */
    private function declarations(string $block): array
    {
        $block = $this->uncommented($block);
        preg_match_all('/(--[a-z0-9-]+):\s*([^;]+);/i', $block, $matches, PREG_SET_ORDER);
        $declarations = [];

        foreach ($matches as $match) {
            $declarations[$match[1]] = trim($match[2]);
        }

        return $declarations;
    }
}
