<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Settings\BackupSettings;

/**
 * The Drive folder and the Google credentials file read from the encrypted settings. Two credential kinds are
 * accepted, told apart by the `type` field of the file Google hands out: a service account key (`service_account`,
 * uploads into a shared drive) and an authorized user (`authorized_user`, uploads on behalf of a person).
 */
final readonly class DriveCredentials
{
    public const string SERVICE_ACCOUNT = 'service_account';

    public const string AUTHORIZED_USER = 'authorized_user';

    private const array REQUIRED_FIELDS = [
        self::SERVICE_ACCOUNT => ['client_email', 'private_key'],
        self::AUTHORIZED_USER => ['client_id', 'client_secret', 'refresh_token'],
    ];

    /**
     * @param  array<string, string>  $fields
     */
    private function __construct(public string $folderId, public string $type, private array $fields) {}

    /**
     * @throws DriveNotConfigured
     */
    public static function fromSettings(BackupSettings $settings): self
    {
        $folderId = trim((string) $settings->drive_folder_id);

        if ($folderId === '') {
            throw new DriveNotConfigured('The Google Drive folder is not set (settings: backup.drive_folder_id).');
        }

        return new self($folderId, ...self::parse(trim((string) $settings->drive_credentials)));
    }

    public static function isConfigured(BackupSettings $settings): bool
    {
        return trim((string) $settings->drive_folder_id) !== '' && trim((string) $settings->drive_credentials) !== '';
    }

    public function field(string $name): string
    {
        return $this->fields[$name];
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     *
     * @throws DriveNotConfigured
     */
    private static function parse(string $json): array
    {
        if ($json === '') {
            throw new DriveNotConfigured('The Google Drive credentials are not set (settings: backup.drive_credentials).');
        }

        $decoded = json_decode($json, true);
        $type = is_array($decoded) && is_string($decoded['type'] ?? null) ? $decoded['type'] : '';

        if (! is_array($decoded) || ! isset(self::REQUIRED_FIELDS[$type])) {
            throw new DriveNotConfigured('The Google Drive credentials are not a service account or authorized user JSON file (settings: backup.drive_credentials).');
        }

        $fields = [];

        foreach (self::REQUIRED_FIELDS[$type] as $name) {
            if (! is_string($decoded[$name] ?? null) || $decoded[$name] === '') {
                throw new DriveNotConfigured('The Google Drive credentials lack the field '.$name.' (settings: backup.drive_credentials).');
            }

            $fields[$name] = $decoded[$name];
        }

        return [$type, $fields];
    }
}
