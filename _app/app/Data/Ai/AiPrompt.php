<?php

declare(strict_types=1);

namespace App\Data\Ai;

/**
 * What goes to the AI provider: the standing rules and the request. It is built only from catalog facts and the editor's instruction.
 */
final readonly class AiPrompt
{
    public function __construct(public string $system, public string $user, public string $locale) {}
}
