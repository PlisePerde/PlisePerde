<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppPlatform;
use App\Enums\AppPushEnvironment;
use App\Enums\PushPermission;
use App\Models\Concerns\HasPublicId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One phone with the store app (spec 092). The push token is encrypted; token_hash finds and de-duplicates it.
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $user_id
 * @property AppPlatform $platform
 * @property AppPushEnvironment $environment
 * @property string $token_hash
 * @property string $token
 * @property string $locale
 * @property string|null $app_version
 * @property string|null $os_version
 * @property PushPermission $permission
 * @property CarbonImmutable $last_seen_at
 * @property CarbonImmutable|null $disabled_at
 * @property string|null $disabled_reason
 */
#[Fillable(['user_id', 'platform', 'environment', 'token_hash', 'token', 'locale', 'app_version', 'os_version', 'permission', 'last_seen_at', 'disabled_at', 'disabled_reason'])]
final class AppDevice extends Model
{
    use HasPublicId;

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Phones that can be sent to: not switched off and the person did not refuse notifications.
     *
     * @param  Builder<AppDevice>  $query
     */
    public function scopeReachable(Builder $query): void
    {
        $query->whereNull('disabled_at')->where('permission', '!=', PushPermission::Denied->value);
    }

    protected function casts(): array
    {
        return [
            'platform' => AppPlatform::class,
            'environment' => AppPushEnvironment::class,
            'permission' => PushPermission::class,
            'token' => 'encrypted',
            'last_seen_at' => 'immutable_datetime',
            'disabled_at' => 'immutable_datetime',
        ];
    }

    protected $hidden = ['token', 'token_hash'];
}
