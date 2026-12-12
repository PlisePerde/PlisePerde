<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Enums\AppPlatform;
use App\Enums\AppPushEnvironment;
use App\Enums\PushPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What the store app tells the site about its phone (spec 092 R3).
 */
final class RegisterAppDeviceRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'min:32', 'max:4096'],
            'platform' => ['required', Rule::enum(AppPlatform::class)],
            'environment' => ['required', Rule::enum(AppPushEnvironment::class)],
            'permission' => ['required', Rule::enum(PushPermission::class)],
            'locale' => ['required', 'string', Rule::exists('locales', 'code')],
            'app_version' => ['nullable', 'string', 'max:20'],
            'os_version' => ['nullable', 'string', 'max:20'],
        ];
    }
}
