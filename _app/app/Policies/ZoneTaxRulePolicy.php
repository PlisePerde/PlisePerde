<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ZoneTaxRule;
use App\Services\Regions\TaxRuleUsage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * VAT rates of a sales zone (blueprint admin-regions-tax-fx.md): no permission of their own; whoever may update the zone may add
 * a rate. A rate is deleted only while it is unused.
 */
final class ZoneTaxRulePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Zone';
    }

    #[\Override]
    public function create(AuthUser $user): bool
    {
        return $this->update($user);
    }

    /**
     * Only a rate nothing was priced with can be withdrawn (TaxRuleUsage).
     */
    #[\Override]
    public function delete(AuthUser $user, ?Model $record = null): bool
    {
        return $record instanceof ZoneTaxRule && $this->update($user) && app(TaxRuleUsage::class)->isUnused($record);
    }

    #[\Override]
    public function deleteAny(AuthUser $user): bool
    {
        return false;
    }
}
