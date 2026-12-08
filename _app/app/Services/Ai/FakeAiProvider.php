<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Data\Ai\AiCompletion;
use App\Data\Ai\AiPrompt;

/**
 * Offline driver for development and tests: answers with a fixed text, or with a short placeholder built from the request.
 * It never calls a network and has no key.
 */
final readonly class FakeAiProvider implements AiProviderInterface
{
    public function __construct(private ?string $reply = null) {}

    public function complete(AiPrompt $prompt, ?string $model): AiCompletion
    {
        return new AiCompletion($this->reply ?? 'Örnek metin ('.$prompt->locale.'): '.mb_substr($prompt->user, 0, 80), $model ?? 'fake-1');
    }
}
