<?php

declare(strict_types=1);

namespace App\Services\Store;

use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpToken;

/**
 * Reads the props and slots of a storefront component from its Blade file, so the catalogue never keeps a second hand-written
 * list (spec 064, design.md 3.1). The registry only adds descriptions.
 */
final class ComponentProps
{
    private const string DIRECTORY = 'views/components/store';

    /** Variables Blade itself provides; they are neither props nor slots. */
    private const array BUILT_IN = ['slot', 'attributes', 'errors', 'loop', 'component', 'this', '__env', '__data', 'app', '__laravel_slots'];

    /** @var array<string, ComponentSignature> */
    private array $read = [];

    public function for(string $name): ComponentSignature
    {
        return $this->read[$name] ??= $this->parse($this->source($name));
    }

    /** Reads the signature of a template given as text; `for()` is this for a component file. */
    public function parse(string $template): ComponentSignature
    {
        $template = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $template);
        $props = $this->props($template);

        return new ComponentSignature($props, $this->slots($template, array_column($props, 'name')));
    }

    /** A Blade snippet that can be copied: the required props, then the slots the component prints. */
    public function example(string $name): string
    {
        $signature = $this->for($name);
        $opening = '<x-store.'.$name;

        foreach ($signature->props as $prop) {
            if ($prop['required']) {
                $opening .= ' :'.$this->attribute($prop['name']).'="$'.$prop['name'].'"';
            }
        }

        if ($signature->slots === []) {
            return $opening.' />';
        }

        $lines = [$opening.'>'];

        foreach ($signature->slots as $slot) {
            $lines[] = $slot === ComponentSignature::DEFAULT_SLOT ? '    {{ $content }}' : '    <x-slot:'.$slot.'>{{ $'.$slot.' }}</x-slot:'.$slot.'>';
        }

        $lines[] = '</x-store.'.$name.'>';

        return implode("\n", $lines);
    }

    /** The attribute form of a prop name, for example `removeLabel` becomes `remove-label`. */
    public function attribute(string $prop): string
    {
        return Str::kebab($prop);
    }

    private function source(string $name): string
    {
        $path = resource_path(self::DIRECTORY.'/'.$name.'.blade.php');

        if (preg_match('/^[a-z0-9-]+$/', $name) !== 1 || ! is_file($path)) {
            throw new InvalidArgumentException('Unknown storefront component: '.$name);
        }

        return (string) file_get_contents($path);
    }

    /** @return list<array{name: string, required: bool, default: string|null}> */
    private function props(string $template): array
    {
        $start = strpos($template, '@props(');

        if ($start === false) {
            return [];
        }

        $props = [];

        foreach ($this->entries(substr($template, $start + strlen('@props('))) as [$key, $default]) {
            $props[] = ['name' => trim($key, '\'"'), 'required' => $default === null, 'default' => $default];
        }

        return $props;
    }

    /**
     * The entries of the array literal that follows `@props(`, split by the PHP tokenizer so commas inside strings and nested
     * arrays do not split an entry.
     *
     * @return list<array{string, string|null}> key literal, default source or null
     */
    private function entries(string $rest): array
    {
        $entries = [];
        $key = '';
        $default = null;
        $depth = 0;

        foreach (array_slice(PhpToken::tokenize('<?php '.$rest), 1) as $token) {
            $text = $token->text;

            if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                continue;
            }

            if (in_array($text, ['[', '(', '{'], true)) {
                $depth++;

                if ($depth === 1) {
                    continue;
                }
            } elseif (in_array($text, [']', ')', '}'], true)) {
                $depth--;

                if ($depth === 0) {
                    break;
                }
            } elseif ($depth === 1 && $text === ',') {
                $entries = $this->push($entries, $key, $default);
                [$key, $default] = ['', null];

                continue;
            } elseif ($depth === 1 && $token->is(T_DOUBLE_ARROW)) {
                $default = '';

                continue;
            }

            if ($default === null) {
                $key .= $text;
            } else {
                $default .= $text;
            }
        }

        return $this->push($entries, $key, $default);
    }

    /**
     * @param  list<array{string, string|null}>  $entries
     * @return list<array{string, string|null}>
     */
    private function push(array $entries, string $key, ?string $default): array
    {
        if (trim($key) !== '') {
            $entries[] = [trim($key), $default === null ? null : trim((string) preg_replace('/\s+/', ' ', $default))];
        }

        return $entries;
    }

    /**
     * The default slot when `$slot` is printed or asked about, and every other variable the template treats as a slot: one it
     * reads but neither receives as a prop nor assigns itself.
     *
     * @param  list<string>  $props
     * @return list<string>
     */
    private function slots(string $template, array $props): array
    {
        $slots = preg_match('/\$slot(?![A-Za-z0-9_])/', $template) === 1 ? [ComponentSignature::DEFAULT_SLOT] : [];
        // Inside @error Blade hands the template a message of its own.
        $template = (string) preg_replace('/@error\b.*?@enderror/s', '', $template);
        $name = '\$([A-Za-z_][A-Za-z0-9_]*)';
        preg_match_all('/isset\(\s*'.$name.'\s*\)|\{\{\s*'.$name.'\s*(?:\}\}|\?\?)|\{!!\s*'.$name.'\s*(?:!!\}|\?\?)|'.$name.'(?:\?)?->(?:isEmpty|isNotEmpty|attributes)\b/', $template, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $candidate = implode('', array_slice($match, 1));

            if (! in_array($candidate, [...$props, ...self::BUILT_IN, ...$slots], true) && ! $this->assigns($template, $candidate)) {
                $slots[] = $candidate;
            }
        }

        return $slots;
    }

    private function assigns(string $template, string $variable): bool
    {
        $quoted = preg_quote($variable, '/');
        $patterns = [
            '/\$'.$quoted.'\s*(?:\?\?|\.|\+)?=(?![=>])/',
            '/\bas\s+(?:\$\w+\s*=>\s*)?&?\$'.$quoted.'\b/',
            '/\bas\s+(?:\$\w+\s*=>\s*)?\[[^\]]*\$'.$quoted.'\b/',
            '/\[[^\[\]]*\$'.$quoted.'\b[^\[\]]*\]\s*=(?![=>])/',
            '/\b(?:fn|function)\s*\([^)]*\$'.$quoted.'\b/',
            '/@aware\(\[[^\]]*\''.$quoted.'\'/',
        ];

        return array_any($patterns, fn (string $pattern): bool => preg_match($pattern, $template) === 1);
    }
}
