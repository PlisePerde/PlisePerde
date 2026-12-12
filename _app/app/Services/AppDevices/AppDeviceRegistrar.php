<?php

declare(strict_types=1);

namespace App\Services\AppDevices;

use App\Enums\AppPlatform;
use App\Enums\AppPushEnvironment;
use App\Enums\PushPermission;
use App\Models\AppDevice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the list of phones with the store app (spec 092): a phone is found by its token, so a phone that registers again
 * (the token is the same, the member or the language may differ) updates its row instead of adding one.
 */
final class AppDeviceRegistrar
{
    public const string SESSION_KEY = 'app_device_id';

    /**
     * @param  array{token: string, platform: string, environment: string, locale: string, permission: string, app_version?: string|null, os_version?: string|null}  $data
     */
    public function register(array $data, ?int $userId): AppDevice
    {
        $hash = AppDevice::hashToken($data['token']);

        return DB::transaction(function () use ($data, $userId, $hash): AppDevice {
            $device = AppDevice::query()->where('token_hash', $hash)->lockForUpdate()->first() ?? new AppDevice(['token_hash' => $hash]);

            $device->fill([
                'token' => $data['token'],
                'platform' => AppPlatform::from($data['platform']),
                'environment' => AppPushEnvironment::from($data['environment']),
                'locale' => $data['locale'],
                'permission' => PushPermission::from($data['permission']),
                'app_version' => $data['app_version'] ?? null,
                'os_version' => $data['os_version'] ?? null,
                'last_seen_at' => CarbonImmutable::now(),
                'disabled_at' => null,
                'disabled_reason' => null,
            ]);

            if ($userId !== null) {
                $device->user_id = $userId;
            }

            $device->save();

            return $device;
        });
    }

    /** A member who signs in on a phone takes it over; a phone signed out of its member belongs to nobody (no one else's notifications). */
    public function link(int $deviceId, ?int $userId): void
    {
        AppDevice::query()->whereKey($deviceId)->update(['user_id' => $userId]);
    }

    /** The phone says the member refused (or allowed) notifications. */
    public function disable(AppDevice $device, string $reason): void
    {
        $device->forceFill(['disabled_at' => CarbonImmutable::now(), 'disabled_reason' => $reason])->save();
    }
}
