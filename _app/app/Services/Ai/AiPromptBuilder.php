<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\Ai\AiFacts;
use App\Data\Ai\AiPrompt;
use App\Enums\AiContentType;
use App\Services\Localization\Locales;

/**
 * Builds the request from the content type, the language rules (ICR-58), catalog facts and the editor's instruction. Nothing about
 * a customer, an order or an address can enter here, because no input of this class carries it (AI-32).
 */
final class AiPromptBuilder
{
    public function build(AiContentType $type, string $locale, ?AiFacts $facts, ?string $topic, ?string $instruction): AiPrompt
    {
        $style = (string) config('ai.style_rules.'.$locale, config('ai.style_rules.'.app(Locales::class)->default()->code));
        $terms = (array) config('ai.glossary.'.$locale, []);
        $system = trim(config('ai.standing_rules').' '.$style.($terms === [] ? '' : ' Terms to use: '.implode(', ', $terms).'.'));
        $lines = ['type: '.$type->value, 'language: '.$locale, 'max characters: '.config()->integer('ai.length_limits.'.$type->value)];

        if ($topic !== null && trim($topic) !== '') {
            $lines[] = 'topic: '.trim($topic);
        }

        foreach ($facts->lines ?? [] as $line) {
            $lines[] = $line;
        }

        if ($instruction !== null && trim($instruction) !== '') {
            $lines[] = 'instruction: '.trim($instruction);
        }

        return new AiPrompt($system, implode("\n", $lines), $locale);
    }
}
