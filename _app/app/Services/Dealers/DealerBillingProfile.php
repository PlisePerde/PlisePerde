<?php

declare(strict_types=1);

namespace App\Services\Dealers;

use App\Models\DealerApplication;

/**
 * The company name and tax number an approved dealer gave in the application, so the checkout opens with the corporate invoice
 * already filled in instead of asking for them with every order (TD-209). Nothing is stored on the account twice: the approved
 * application stays the single source.
 */
final readonly class DealerBillingProfile
{
    /**
     * @return array{company: string, tax_number: string}|null null when the member is not an approved dealer
     */
    public function of(int $userId): ?array
    {
        $application = DealerApplication::query()->where('customer_user_id', $userId)->where('status', 'approved')->orderByDesc('decided_at')->first();

        if (! $application instanceof DealerApplication) {
            return null;
        }

        return ['company' => $application->company_name, 'tax_number' => (string) $application->tax_number];
    }
}
