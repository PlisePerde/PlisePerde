<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Services\Regions\CountryZones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The delivery country picked in the header (BLG-07).
 */
final class SelectRegionRequest extends FormRequest
{
    private const int MAX_RETURN_LENGTH = 2000;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'country' => ['required', 'string', 'size:2', Rule::in(app(CountryZones::class)->sellableCountries())],
        ];
    }

    /**
     * The page the form says it stands on (path, query and fragment). Only an address inside this site is taken; anything else
     * is ignored, so the form cannot be used to send a visitor elsewhere.
     */
    public function returnPath(): ?string
    {
        $path = $this->input('return');

        return is_string($path) && strlen($path) <= self::MAX_RETURN_LENGTH && preg_match('#^/(?![/\\\\])[^\\\\\x00-\x20\x7F]*$#', $path) === 1 ? $path : null;
    }
}
