<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

/**
 * One banner button press.
 */
final class StoreBannerClickRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['banner' => ['required', 'string', 'regex:/^[0-9A-Z]{26}$/']];
    }
}
