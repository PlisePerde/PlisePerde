<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingsKeyHealth;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;

/**
 * Re-writes every stored encrypted value with the current APP_KEY after a rotation (secrets-licenses.md §5.2). Old values are
 * read through APP_PREVIOUS_KEYS. A value no key can open is left untouched and counted, so nothing is ever lost; values are
 * never logged or printed.
 */
final readonly class EncryptedDataRotator
{
    /** table => columns written with the string encrypter (model `encrypted` casts and Crypt::encryptString). */
    private const array STRING_COLUMNS = [
        'users' => ['app_authentication_secret', 'app_authentication_recovery_codes'],
        'refunds' => ['payee_iban'],
        'customer_addresses' => ['national_id'],
        'order_addresses' => ['national_id'],
        'returns' => ['refund_account_iban'],
        'app_devices' => ['token'],
    ];

    private const int CHUNK = 200;

    public function __construct(private SettingsKeyHealth $settings, private Encrypter $encrypter, private AuditLogger $audit) {}

    /**
     * Every value that can still be opened is rewritten; one unreadable value is no reason to leave the others on the old key.
     *
     * @param  bool  $dryRun  only report what can be opened: nothing is written or audited
     * @return array{rewritten: int, unreadable: list<string>} `unreadable` names places, never values
     */
    public function rotate(bool $dryRun = false): array
    {
        $result = ['rewritten' => 0, 'unreadable' => []];

        DB::transaction(function () use (&$result, $dryRun): void {
            $settings = $this->settings->reencrypt($dryRun);
            $result['rewritten'] = count($settings['rewritten']);
            $result['unreadable'] = $settings['failed'];

            foreach (self::STRING_COLUMNS as $table => $columns) {
                foreach ($columns as $column) {
                    $this->rotateColumn($table, $column, $result, $dryRun);
                }
            }

            if (! $dryRun && $result['rewritten'] > 0) {
                $this->audit->record('settings', 'encryption_rotated', 'Encrypted values rewritten with the current key', ['rewritten' => $result['rewritten'], 'unreadable' => count($result['unreadable']), 'settings' => $settings['rewritten']]);
            }
        });

        return $result;
    }

    /**
     * @param  array{rewritten: int, unreadable: list<string>}  $result
     */
    private function rotateColumn(string $table, string $column, array &$result, bool $dryRun): void
    {
        DB::table($table)->whereNotNull($column)->orderBy('id')->select(['id', $column])->chunkById(self::CHUNK, function ($rows) use ($table, $column, &$result, $dryRun): void {
            foreach ($rows as $row) {
                try {
                    $opened = $this->encrypter->decryptString((string) $row->{$column});

                    if (! $dryRun) {
                        DB::table($table)->where('id', $row->id)->update([$column => $this->encrypter->encryptString($opened)]);
                    }

                    $result['rewritten']++;
                } catch (DecryptException) {
                    $result['unreadable'][] = $table.'.'.$column.' #'.$row->id;
                }
            }
        });
    }
}
