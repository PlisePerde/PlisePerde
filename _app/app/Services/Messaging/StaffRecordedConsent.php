<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Exceptions\ConsentEvidenceException;
use App\Models\Customer;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The only way a staff member grants a commercial-message permission for a customer (IYS-10): with a written or recorded proof
 * kept on the private disk, against the permission text published right now, and with an audit record naming who did it.
 */
final readonly class StaffRecordedConsent
{
    public const string SOURCE = 'admin';

    public const string EVIDENCE_DISK = 'local';

    public const string EVIDENCE_DIRECTORY = 'consent-evidence';

    public function __construct(private ConsentLedger $ledger, private ConsentTexts $texts, private ConsentPreferences $preferences, private Locales $locales, private AuditLogger $audit) {}

    public function grant(Customer $customer, string $channel, string $evidencePath, string $note, User $actor): void
    {
        abort_unless($actor->can('manage_consent') && $actor->can('view_personal_data'), 403);

        if (! in_array($channel, ConsentPreferences::CHANNELS, true)) {
            throw ConsentEvidenceException::channel();
        }

        if (! str_starts_with($evidencePath, self::EVIDENCE_DIRECTORY.'/') || str_contains($evidencePath, '..') || ! Storage::disk(self::EVIDENCE_DISK)->exists($evidencePath)) {
            throw ConsentEvidenceException::evidenceMissing();
        }

        $key = $this->preferences->recipientKey($channel, $channel === 'email' ? $customer->email : $customer->phone) ?? throw ConsentEvidenceException::noAddress();
        $locale = DB::table('users')->where('id', $customer->id)->value('preferred_locale');
        $versionId = $this->texts->current(is_string($locale) && $this->locales->isActive($locale) ? $locale : $this->locales->default()->code)
            ?? throw ConsentEvidenceException::noPublishedText();
        $hash = hash('sha256', (string) Storage::disk(self::EVIDENCE_DISK)->get($evidencePath));

        DB::transaction(function () use ($customer, $channel, $key, $versionId, $evidencePath, $hash, $note, $actor): void {
            $this->ledger->grant($key, $channel, $versionId, self::SOURCE, $customer->id, evidencePath: $evidencePath, evidenceHash: $hash);
            $this->audit->record('customer', 'consent_recorded', 'Commercial-message permission recorded with proof', ['customer' => $customer->public_id, 'channel' => $channel, 'note' => $note, 'evidence_sha256' => $hash], $customer, $actor);
        });
    }
}
