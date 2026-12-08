<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The product whose favourite mark a member switches.
 */
final class ToggleFavoriteRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'product' => ['required', 'string', 'size:26'],
        ];
    }
}
