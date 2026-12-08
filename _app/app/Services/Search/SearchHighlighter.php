<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Localization\TurkishText;
use Illuminate\Support\HtmlString;

/**
 * Splits a name into plain and matching parts for the suggestion list (ARA-35). It matches on the folded text, so "isik"
 * marks "Işık"; the view escapes every part, so neither the name nor the typed query is ever written as markup.
 */
final readonly class SearchHighlighter
{
    public function __construct(private TurkishText $text, private WordForms $forms) {}

    /**
     * @return list<array{text: string, match: bool}> the parts of the name in order; joined they are the name again
     */
    public function parts(string $name, string $query, string $locale): array
    {
        $characters = mb_str_split($name);
        $folded = '';
        $origin = [];

        foreach ($characters as $index => $character) {
            // One character can fold to several ("ß" → "ss") or to nothing; every folded byte remembers where it came from.
            $piece = $this->text->fold($character, $locale);
            $piece = $piece === '' ? ' ' : $piece;
            $folded .= $piece;

            for ($i = 0; $i < strlen($piece); $i++) {
                $origin[] = $index;
            }
        }

        $marked = [];

        foreach ($this->forms->required($this->text->fold($query, $locale), $locale) as $typed) {
            // "perdeler" marks "perde" where the ending is not there.
            $word = array_find($this->forms->of($typed, $locale), static fn (string $form): bool => str_contains($folded, $form));

            if ($word === null) {
                continue;
            }

            $at = (int) strpos($folded, $word);

            for ($i = $at; $i < $at + strlen($word); $i++) {
                $marked[$origin[$i]] = true;
            }
        }

        $parts = [];

        foreach ($characters as $index => $character) {
            $match = isset($marked[$index]);
            $last = count($parts) - 1;

            if ($last >= 0 && $parts[$last]['match'] === $match) {
                $parts[$last]['text'] .= $character;

                continue;
            }

            $parts[] = ['text' => $character, 'match' => $match];
        }

        return $parts;
    }

    /**
     * The parts as one escaped fragment (`<mark>` around the matches). The suggestion list is morphed by Livewire on every
     * keystroke; a flat fragment has no nested template blocks inside the line for the morph to lose track of (TD-002).
     *
     * @param  list<array{text: string, match: bool}>  $parts
     */
    public function markup(array $parts): HtmlString
    {
        return new HtmlString(implode('', array_map(
            static fn (array $part): string => $part['match'] ? '<mark>'.e($part['text']).'</mark>' : e($part['text']),
            $parts,
        )));
    }
}
