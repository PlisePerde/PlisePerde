<?php

declare(strict_types=1);

namespace App\Data\Ai;

final readonly class AiCompletion
{
    /**
     * @param  int|null  $inputTokens  as the provider counted them, null when it does not say
     */
    public function __construct(public string $text, public ?string $model = null, public ?int $inputTokens = null, public ?int $outputTokens = null) {}
}
