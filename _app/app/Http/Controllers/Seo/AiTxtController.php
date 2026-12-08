<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\ContentSignals;
use Illuminate\Http\Response;

/**
 * `/ai.txt` (ai-llm.md AI-23): the Content-Signal values and the switched-off AI bots; 404 while the signals are off.
 */
final readonly class AiTxtController
{
    public function __invoke(ContentSignals $signals): Response
    {
        abort_unless($signals->isEnabled(), 404);

        return response($signals->aiTxt(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
