<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The fabric of a sample, as its public value key.
 */
final class AddFabricSampleRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'fabric' => ['required', 'string', 'max:64'],
        ];
    }
}
