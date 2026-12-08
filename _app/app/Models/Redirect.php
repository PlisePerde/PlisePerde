<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use App\Observers\PageCacheObserver;
use App\Observers\RedirectObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $public_id
 * @property string|null $locale
 * @property string $source_path
 * @property string|null $target_path
 * @property int $status_code
 * @property string $reason
 * @property int $hit_count
 * @property Carbon|null $last_hit_at
 * @property Carbon|null $expires_at
 * @property int|null $created_by_user_id
 */
#[ObservedBy([PageCacheObserver::class, RedirectObserver::class])]
#[Fillable(['locale', 'source_path', 'target_path', 'status_code', 'reason', 'hit_count', 'last_hit_at', 'expires_at', 'created_by_user_id'])]
final class Redirect extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    use HasPublicId;

    /**
     * Redirects that still apply.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(static fn (Builder $expiry) => $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Counts one visit that followed this redirect. A plain query, so the counter neither moves `updated_at` nor writes an audit row.
     */
    public function recordHit(): void
    {
        self::query()->whereKey($this->getKey())->toBase()->update(['hit_count' => DB::raw('hit_count + 1'), 'last_hit_at' => now()]);
    }

    protected function casts(): array
    {
        return ['last_hit_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
