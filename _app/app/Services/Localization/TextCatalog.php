<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

/**
 * The replaceable storefront texts as the language files wrote them, and the rules a replacement must keep (ADR-0334).
 */
final readonly class TextCatalog
{
    private const int RESULTS = 50;

    public function __construct(private TurkishText $text, private TextGroups $groups) {}

    /**
     * @return array<string, string> "group.key.path" => the file's text
     */
    public function defaults(string $locale): array
    {
        $texts = [];

        foreach ($this->groups->all() as $group) {
            $file = lang_path($locale.'/'.$group.'.php');

            if (! is_file($file)) {
                continue;
            }

            foreach (Arr::dot((array) require $file) as $key => $value) {
                if (is_string($value) && ! $this->groups->isProtected($group.'.'.$key)) {
                    $texts[$group.'.'.$key] = $value;
                }
            }
        }

        return $texts;
    }

    public function default(string $locale, string $key): ?string
    {
        return $this->defaults($locale)[$key] ?? null;
    }

    /**
     * @return array<string, string> key => "Area › place — text", matched in the text or the key without minding case
     */
    public function search(string $locale, string $search): array
    {
        $needle = $this->text->fold($search, $locale);
        $found = [];

        foreach ($this->defaults($locale) as $key => $value) {
            if ($needle === '' || str_contains($this->text->fold($value.' '.$key, $locale), $needle)) {
                $found[$key] = $this->label($key, $value);
            }

            if (count($found) === self::RESULTS) {
                break;
            }
        }

        return $found;
    }

    /**
     * What the picker prints for a text: the area it sits in and its place come first, so two texts that begin alike stay
     * apart and the line is never cut before the place (TD-235); the raw key is not printed.
     */
    public function label(string $key, ?string $text = null): string
    {
        [$group, $path] = array_pad(explode('.', $key, 2), 2, '');
        $area = Lang::has('text_override.areas.'.$group) ? (string) __('text_override.areas.'.$group) : str_replace('_', ' ', $group);
        $place = str_replace(['.', '_'], [' › ', ' '], $path);
        $head = $area.($place === '' ? '' : ' › '.$place);

        return $text === null || $text === '' ? $head : $head.' — '.mb_strimwidth($text, 0, 70, '…');
    }

    /**
     * Why a replacement may not be saved: a lost or invented ":name" placeholder would print wrong text, another number
     * of plural forms would break counting, and markup is never printed as markup.
     *
     * @return 'placeholders'|'plurals'|'markup'|'unknown'|null
     */
    public function refusal(string $locale, string $key, string $value): ?string
    {
        $default = $this->default($locale, $key);

        return match (true) {
            $default === null => 'unknown',
            $this->placeholders($default) !== $this->placeholders($value) => 'placeholders',
            substr_count($default, '|') !== substr_count($value, '|') => 'plurals',
            preg_match('/<[a-zA-Z!\/]/', $value) === 1 => 'markup',
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/(?<![A-Za-z0-9]):[a-zA-Z_]+/', $text, $found);
        $names = array_values(array_unique($found[0]));
        sort($names);

        return $names;
    }
}
