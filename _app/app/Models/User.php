<?php

declare(strict_types=1);

namespace App\Models;

use App\Authorization\RoleCeiling;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Exceptions\LastSuperAdminException;
use App\Exceptions\ProtectedAccountException;
use App\Jobs\SendEmailVerificationCode;
use App\Models\Concerns\HasPublicId;
use App\Services\Audit\AccountSecurityAudit;
use App\Services\Audit\TwoFactorAudit;
use App\Services\Identity\AuthGuards;
use App\Services\Identity\EmailKey;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Security\InitialsAvatar;
use BackedEnum;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string|null $country_code
 * @property string|null $pending_email
 * @property string|null $pending_phone
 * @property bool $is_protected
 */
#[Fillable(['name', 'first_name', 'last_name', 'email', 'phone', 'preferred_locale', 'password'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
final class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar, HasEmailAuthentication, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, InteractsWithEmailAuthentication, Notifiable;

    use HasRoles {
        hasPermissionTo as private hasGrantedPermission;
    }
    use MustVerifyEmailTrait;

    /** Roles and permissions belong to the account, whichever sign-in the request runs under (ADR-0747). */
    protected string $guard_name = AuthGuards::STAFF;

    /** `users.status` of an account whose personal data was removed (KVKK erasure); it can never sign in again. */
    public const string STATUS_ANONYMIZED = UserStatus::Anonymized->value;

    /**
     * A grant never lifts the hard limits of the workshop and installer roles, whether it came from the role screen, a second role
     * or a direct assignment (PER-08).
     *
     * @param  string|int|Permission|BackedEnum  $permission
     */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        return $this->hasGrantedPermission($permission, $guardName)
            && ! $this->exceedsRoleCeiling($this->filterPermission($permission, $guardName)->name);
    }

    private function exceedsRoleCeiling(string $permission): bool
    {
        return array_any(
            RoleCeiling::restrictedRoles(),
            fn (StaffRole $role): bool => RoleCeiling::forbids($role, $permission) && $this->hasRole($role->value),
        );
    }

    /**
     * The code-and-link message replaces the framework's link-only notification (MUS-13).
     */
    public function sendEmailVerificationNotification(): void
    {
        SendEmailVerificationCode::dispatch((int) $this->getKey());
    }

    protected static function booted(): void
    {
        self::saving(static function (self $user): void {
            $user->setAttribute('email_key', EmailKey::of((string) $user->email));
        });

        // The maintenance account keeps its mark and its access; only its owner (or the console) changes its other data.
        self::updating(static function (self $user): void {
            if (! $user->getOriginal('is_protected')) {
                return;
            }

            $actor = Auth::user();

            if ($user->isDirty(['is_protected', 'status', 'anonymized_at']) || ($actor instanceof self && ! $actor->is($user))) {
                throw ProtectedAccountException::create();
            }
        });

        self::updated(static function (self $user): void {
            app(TwoFactorAudit::class)->record($user);
            app(AccountSecurityAudit::class)->record($user);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'dealer_number' => 'integer',
            'is_protected' => 'boolean',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * Staff access: the admin panel opens for active, non-anonymized users holding one of the seven staff roles (ROL-01, ROL-10).
     */
    /**
     * Drawn locally: the default provider would hand the name to ui-avatars.com and the panel CSP blocks that host.
     */
    public function getFilamentAvatarUrl(): string
    {
        return app(InitialsAvatar::class)->dataUri((string) $this->name);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match (true) {
            $panel->getId() === 'admin' => ($this->status ?? UserStatus::Active->value) === UserStatus::Active->value && $this->anonymized_at === null && $this->hasAnyRole(StaffRole::names()),
            // Any active account may use the member panel, a staff account too: it is a separate sign-in that opens no staff screen (ADR-0747).
            CustomerPanelPaths::isPanelId($panel->getId()) => ($this->status ?? UserStatus::Active->value) === UserStatus::Active->value && $this->anonymized_at === null,
            default => false,
        };
    }

    /**
     * The last super admin can never be deleted (T-1B.7.03.e). The guard lives here, not in an observer: the
     * permission package detaches the roles in its own deleting hook, which runs before any observer could look.
     */
    public function delete(): ?bool
    {
        if ($this->is_protected) {
            throw ProtectedAccountException::create();
        }

        // The check and the delete run under one lock, so two super admins deleted at the same moment cannot both pass as "not the last".
        return Cache::lock('last-super-admin-delete', 10)->block(5, function (): ?bool {
            if ($this->isLastSuperAdmin()) {
                throw LastSuperAdminException::create();
            }

            return parent::delete();
        });
    }

    /**
     * Accounts any list, picker, filter or counter may show: the protected maintenance account is never among them, not even to
     * itself (CK-029). It is no global scope on purpose: sign-in and the account's own profile still have to find it.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function listable(Builder $query): void
    {
        $query->where('users.is_protected', false);
    }

    /**
     * True when no other super admin could still sign in: this account must keep both the role and its active state.
     * The developer's protected maintenance account is no shop administrator, so it never counts as "another" (CK-029).
     */
    public function isLastSuperAdmin(): bool
    {
        return $this->hasRole(StaffRole::SuperAdmin->value)
            && ! self::role(StaffRole::SuperAdmin->value)->whereKeyNot($this->getKey())->where('users.is_protected', false)->where('status', UserStatus::Active->value)->exists();
    }
}
