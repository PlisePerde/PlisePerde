<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\StaffRole;
use App\Models\User;
use App\Settings\SecuritySettings;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Narrows Filament's panel-wide "MFA is required" rule to the roles listed in `security.mfa_required_roles` plus the fixed baseline of StaffRole (ADM-07, ROL-04).
 * A staff member holding none of those roles is let through; everyone else must have a second factor set up.
 */
final readonly class RequireMfaForConfiguredRoles
{
    public function __construct(private SecuritySettings $security, private EnsureMultiFactorAuthenticationIsEnabled $filamentCheck) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        // The baseline roles are required even if an older stored value lists none of them.
        if ($user instanceof User && ! $user->hasAnyRole([...StaffRole::mfaBaseline(), ...$this->security->mfa_required_roles])) {
            return $next($request);
        }

        return $this->filamentCheck->handle($request, $next);
    }
}
