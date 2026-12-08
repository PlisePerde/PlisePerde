<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\Cache\RequestMemo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;

/**
 * The stored encrypted settings and whether the application keys still open them (SET-05, SEC-23). Decryption tries the
 * current `APP_KEY` and then `APP_PREVIOUS_KEYS`. Only key names leave this class, never a value.
 */
final readonly class SettingsKeyHealth
{
    public function __construct(private SettingsCatalog $catalog, private RequestMemo $memo) {}

    /**
     * @return list<string> "group.name" of the encrypted values no configured key can open
     */
    public function undecryptable(): array
    {
        return $this->memo->remember('settings-undecryptable', function (): array {
            $keys = [];

            foreach ($this->stored() as $key => $payload) {
                if ($this->open($payload) === null) {
                    $keys[] = $key;
                }
            }

            return $keys;
        });
    }

    /**
     * Writes every encrypted value that can still be opened again with the current key, so the previous key can be removed.
     * All or nothing: one unreadable value is no reason to leave the others on the old key, so it is only reported.
     *
     * @return array{rewritten: list<string>, failed: list<string>}
     */
    public function reencrypt(bool $dryRun = false): array
    {
        $result = ['rewritten' => [], 'failed' => []];

        DB::transaction(function () use (&$result, $dryRun): void {
            foreach ($this->stored() as $key => $payload) {
                $opened = $this->open($payload);

                if ($opened === null) {
                    $result['failed'][] = $key;

                    continue;
                }

                if (! $dryRun) {
                    KeyTolerantSettingsRepository::configured()->storeRawPayload($key, json_encode(encrypt($opened[0]), JSON_THROW_ON_ERROR));
                }

                $result['rewritten'][] = $key;
            }
        });

        $this->memo->flush();

        return $result;
    }

    /**
     * @return array<string, string> "group.name" => stored ciphertext; empty values are left out
     */
    private function stored(): array
    {
        $encrypted = [];

        foreach ($this->catalog->classesByGroup() as $group => $class) {
            foreach ($class::encrypted() as $name) {
                $encrypted[$group.'.'.$name] = true;
            }
        }

        $stored = [];

        foreach (KeyTolerantSettingsRepository::configured()->rawPayloads() as $key => $raw) {
            $payload = isset($encrypted[$key]) ? json_decode($raw, true) : null;

            if (is_string($payload)) {
                $stored[$key] = $payload;
            }
        }

        return $stored;
    }

    /**
     * @return array{mixed}|null the decrypted value wrapped, null when no key opens it
     */
    private function open(string $payload): ?array
    {
        try {
            return [decrypt($payload)];
        } catch (DecryptException) {
            return null;
        }
    }
}
