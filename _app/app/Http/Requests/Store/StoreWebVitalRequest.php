<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One real-user Core Web Vitals report.
 */
final class StoreWebVitalRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'metric' => ['required', 'string', Rule::in(config()->array('analytics.rum.metrics'))],
            'value' => ['required', 'numeric', 'min:0', 'max:'.config()->integer('analytics.rum.max_value')],
            'page_type' => ['required', 'string', 'regex:/^[a-z-]{1,32}$/'],
            'device' => ['required', 'string', 'in:mobile,desktop'],
        ];
    }
}
