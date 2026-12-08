<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Ai\AiCompletion;
use App\Data\Ai\AiPrompt;
use App\Exceptions\Ai\AiContentException;

/**
 * A text generation service (ICR-55). The driver is chosen by `integrations.ai_provider`; the key comes from the encrypted
 * `integrations.ai_api_key` and must never appear in a log or an error message (ICR-56).
 */
interface AiProviderInterface
{
    /**
     * @throws AiContentException when the provider cannot be reached or refuses the request
     */
    public function complete(AiPrompt $prompt, ?string $model): AiCompletion;
}
