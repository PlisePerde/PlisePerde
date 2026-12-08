<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Settings\RetentionSettings;
use Illuminate\Support\Facades\DB;

/**
 * Anonymises dealer applications whose decision is older than `retention.dealer_application_retention_years`. The row, its
 * status and its dates stay so the decisions remain countable; every field that names the applicant is masked or emptied.
 * Undecided applications are never touched, and with the setting empty nothing is: the period is the counsel's decision (Q-14).
 */
final readonly class DealerApplicationPurger
{
    public const string MASK = '-';

    private const string ADDRESS_DOMAIN = '@anonymized.invalid';

    public function __construct(private RetentionSettings $retention) {}

    /**
     * @return int applications anonymised
     */
    public function purge(): int
    {
        $years = $this->retention->dealer_application_retention_years;

        if ($years === null || $years < 1) {
            return 0;
        }

        $cutoff = now()->subYears($years);
        $rows = 0;

        DB::table('dealer_applications')
            ->whereNotNull('decided_at')
            ->where('decided_at', '<', $cutoff)
            ->where('email', 'not like', '%'.self::ADDRESS_DOMAIN)
            ->select(['id', 'public_id'])
            ->chunkById(config()->integer('ops.prune.batch_size'), function ($applications) use (&$rows): void {
                foreach ($applications as $application) {
                    $rows += DB::table('dealer_applications')->where('id', $application->id)->update([
                        'company_name' => self::MASK,
                        'contact_name' => self::MASK,
                        'email' => 'anon-'.$application->public_id.self::ADDRESS_DOMAIN,
                        'phone' => self::MASK,
                        'tax_number' => null,
                        'city' => null,
                        'message' => null,
                        'decision_note' => null,
                        'info_request_note' => null,
                        'internal_note' => null,
                        'updated_at' => now(),
                    ]);
                }
            });

        return $rows;
    }
}
