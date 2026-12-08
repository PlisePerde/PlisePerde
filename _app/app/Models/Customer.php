<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StaffRole;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A shop customer as staff see them (the users table without staff accounts). The admin panel gets its own model so the
 * customer permissions and the staff user permissions never mix (ROL-11).
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string $email
 * @property string|null $phone
 * @property string $status
 * @property Carbon|null $created_at
 */
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
final class Customer extends Model
{
    use HasPublicId;

    #[\Override]
    protected $table = 'users';

    protected static function booted(): void
    {
        self::addGlobalScope('customers_only', static function (Builder $query): void {
            $query->whereNotIn('users.id', static function ($sub): void {
                $sub->select('model_id')->from('model_has_roles')->where('model_type', User::class)->whereIn('role_id', static function ($roles): void {
                    $roles->select('id')->from('roles')->whereIn('name', StaffRole::names());
                });
            });
        });
    }

    /**
     * @return BelongsTo<CustomerGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'user_id');
    }
}
