<?php

declare(strict_types=1);

namespace App\Services\Seo\BusinessProfile;

use App\Models\BusinessProfileSync;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * "Update the Google Business Profile too" (AI-26). The profile is edited by hand, so after any contact detail changes the panel
 * keeps asking until a staff member marks the current values as copied there.
 */
final readonly class BusinessProfileReminder
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $before  the contact values before the change
     * @param  array<string, mixed>  $after  the contact values after it
     */
    public function contactChanged(array $before, array $after): void
    {
        $previous = $this->fingerprint($before);
        $current = $this->fingerprint($after);

        if ($previous === $current) {
            return;
        }

        $row = BusinessProfileSync::query()->orderBy('id')->first();

        if (! $row instanceof BusinessProfileSync) {
            // The values before the first change are the ones the profile was filled with.
            BusinessProfileSync::query()->create(['fingerprint' => $current, 'confirmed_fingerprint' => $previous, 'changed_at' => now()]);

            return;
        }

        $row->update(['fingerprint' => $current, 'changed_at' => now()]);
    }

    public function isPending(): bool
    {
        $row = BusinessProfileSync::query()->orderBy('id')->first();

        return $row instanceof BusinessProfileSync && $row->fingerprint !== $row->confirmed_fingerprint;
    }

    public function confirm(User $actor): void
    {
        $row = BusinessProfileSync::query()->orderBy('id')->first();

        if (! $row instanceof BusinessProfileSync) {
            return;
        }

        $row->update(['confirmed_fingerprint' => $row->fingerprint, 'confirmed_at' => now(), 'confirmed_by_user_id' => $actor->id]);
        $this->audit->record('settings', 'updated', 'settings.business_profile_confirmed', []);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function fingerprint(array $values): string
    {
        ksort($values);

        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
}
