<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Http\Requests\Store\RegisterAppDeviceRequest;
use App\Services\AppDevices\AppDeviceRegistrar;
use Illuminate\Http\JsonResponse;

/**
 * Technical JSON endpoint the store app's script calls with the phone's push token (no trailing slash: not a page).
 * The device is remembered in the session, so signing in or out later links or unlinks exactly this phone.
 */
final readonly class AppDeviceController
{
    public function __construct(private AppDeviceRegistrar $devices) {}

    public function store(RegisterAppDeviceRequest $request): JsonResponse
    {
        /** @var array{token: string, platform: string, environment: string, locale: string, permission: string, app_version?: string|null, os_version?: string|null} $data */
        $data = $request->validated();
        $userId = $request->user()?->getAuthIdentifier();

        $device = $this->devices->register($data, $userId === null ? null : (int) $userId);
        $request->session()->put(AppDeviceRegistrar::SESSION_KEY, $device->id);

        return response()->json(['registered' => true]);
    }
}
