<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Localization\TextNormalizer;
use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Every typed value enters the application in Unicode NFC (conventions.md section 4). The Livewire component snapshot is signed
 * and must reach Livewire byte for byte, so it is left alone; the typed values travel beside it in `updates` and are normalized.
 * Signatures of webhook bodies are checked on the raw content, which this does not change.
 */
final class NormalizeUnicodeInput extends TransformsRequest
{
    protected function transform($key, $value): mixed
    {
        if (! is_string($value) || str_ends_with((string) $key, 'snapshot')) {
            return $value;
        }

        return TextNormalizer::nfc($value);
    }
}
