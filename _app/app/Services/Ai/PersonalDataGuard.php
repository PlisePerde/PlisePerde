<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Exceptions\Ai\AiContentException;

/**
 * Keeps customer personal data away from the AI provider (AI-32, KVG-27): the editor's free text is refused when it holds an
 * e-mail address, a phone number, a national id, an IBAN, an order number, a door-number style address or a customer's full
 * name. The patterns live in `config/ai.php`.
 */
final readonly class PersonalDataGuard
{
    public function __construct(private CustomerNameGuard $names) {}

    /**
     * @throws AiContentException
     */
    public function assertClean(?string ...$texts): void
    {
        /** @var array<string, string> $patterns */
        $patterns = config('ai.personal_data_patterns');

        foreach ($texts as $text) {
            if ($text === null || $text === '') {
                continue;
            }

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    throw AiContentException::personalData();
                }
            }

            if ($this->names->mentionsCustomer($text)) {
                throw AiContentException::personalData();
            }
        }
    }
}
