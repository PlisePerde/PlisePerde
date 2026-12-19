<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Localization\TurkishText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Turkish title starts every word with a capital (TRK-07, ADR-0849): "Karabük plise perde" is refused and the editor is shown
 * "Karabük Plise Perde". Conjunctions, "vs", units, abbreviations and live tokens keep their case (TurkishText::heading). A title in
 * another language follows that language's own rule (CEV-28) and is not checked here.
 */
final readonly class TurkishHeading implements ValidationRule
{
    public function __construct(private string $locale) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->locale !== 'tr' || ! is_string($value) || trim($value) === '') {
            return;
        }

        $heading = app(TurkishText::class)->heading($value, $this->locale);

        if ($heading !== $value) {
            $fail('seo_panel.heading_case')->translate(['heading' => $heading]);
        }
    }
}
