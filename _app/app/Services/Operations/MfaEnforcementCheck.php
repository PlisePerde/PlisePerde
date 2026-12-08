<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\StaffRole;
use App\Filament\PanelIds;
use App\Settings\SecuritySettings;
use Filament\Facades\Filament;

/**
 * Two-factor authentication must be mandatory for staff (ADM-07, ROL-04). Lists what weakens it; empty when sound.
 */
final readonly class MfaEnforcementCheck
{
    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        if (Filament::getPanel(PanelIds::ADMIN)?->isMultiFactorAuthenticationRequired() !== true) {
            $problems[] = 'Two-factor authentication is not required on the admin panel (ADMIN_MFA_REQUIRED).';
        }

        $roles = rescue(static fn (): array => app(SecuritySettings::class)->mfa_required_roles, [], false);

        foreach (array_diff(StaffRole::mfaBaseline(), $roles) as $missing) {
            $problems[] = 'The security.mfa_required_roles setting does not include '.$missing.'.';
        }

        return $problems;
    }
}
