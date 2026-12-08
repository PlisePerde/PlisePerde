<?php

declare(strict_types=1);

namespace App\Data\Invoicing;

use App\Services\Localization\TurkishText;

/**
 * The integrator's own state of an issued document, as it names it, with its code or note when it gives one.
 */
final readonly class DocumentStatus
{
    public function __construct(public string $state, public ?string $detail = null) {}

    /**
     * Whether the integrator says the document no longer stands: `cancelled`, `rejected`, or null while it stands (J-03). The words
     * that count are `invoicing.provider_outcomes`.
     */
    public function ending(): ?string
    {
        $state = app(TurkishText::class)->lower(trim($this->state));

        foreach (['cancelled', 'rejected'] as $outcome) {
            if (in_array($state, config()->array('invoicing.provider_outcomes.'.$outcome), true)) {
                return $outcome;
            }
        }

        return null;
    }
}
