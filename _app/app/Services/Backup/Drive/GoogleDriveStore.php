<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Contracts\DriveStore;
use App\Services\Backup\BackupException;
use App\Settings\BackupSettings;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Google Drive API v3 over the HTTP client (no package): list, delete and upload into one folder. The upload itself
 * is `ResumableUpload`. Sources: developers.google.com/workspace/drive/api/reference/rest/v3/files (list, delete) and
 * /guides/manage-uploads. `supportsAllDrives` is always sent, because a service account can only write into a shared drive.
 */
final class GoogleDriveStore implements DriveStore
{
    private const string ARCHIVE_MIME = 'application/zip';

    private ?DriveCredentials $credentials = null;

    private ?string $token = null;

    public function __construct(private readonly BackupSettings $settings, private readonly DriveAccessToken $tokens) {}

    public function upload(string $localPath, string $name): DriveFile
    {
        $size = is_file($localPath) ? (int) filesize($localPath) : 0;

        if ($size <= 0) {
            throw new BackupException('The archive to send to Google Drive is missing or empty.');
        }

        $start = $this->send(fn (): Response => $this->request()
            ->withHeaders(['X-Upload-Content-Type' => self::ARCHIVE_MIME, 'X-Upload-Content-Length' => (string) $size])
            ->withQueryParameters(['uploadType' => 'resumable', 'supportsAllDrives' => 'true'])
            ->post(config()->string('ops_backup.drive.upload_url').'/files', ['name' => $name, 'parents' => [$this->credentials()->folderId]]), 'start the upload');

        $session = $start->header('Location');

        if ($session === '') {
            throw new BackupException('Google Drive did not return an upload session.');
        }

        $id = new ResumableUpload($session, $localPath, $size, self::ARCHIVE_MIME)->run();

        return new DriveFile($id, $name, $size);
    }

    public function list(): array
    {
        $files = [];
        $pageToken = null;

        do {
            $response = $this->send(fn (): Response => $this->request()->get(config()->string('ops_backup.drive.api_url').'/files', array_filter([
                'q' => "'".addcslashes($this->credentials()->folderId, "\\'")."' in parents and trashed = false",
                'fields' => 'nextPageToken, files(id, name, size)',
                'orderBy' => 'name desc',
                'pageSize' => config()->integer('ops_backup.drive.page_size'),
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
                'pageToken' => $pageToken,
            ], static fn (mixed $value): bool => $value !== null)), 'list the folder');

            foreach ((array) $response->json('files') as $file) {
                if (is_array($file) && is_string($file['id'] ?? null) && is_string($file['name'] ?? null)) {
                    $files[] = new DriveFile($file['id'], $file['name'], (int) ($file['size'] ?? 0));
                }
            }

            $pageToken = $response->json('nextPageToken');
        } while (is_string($pageToken) && $pageToken !== '');

        usort($files, static fn (DriveFile $a, DriveFile $b): int => strcmp($b->name, $a->name));

        return $files;
    }

    public function delete(DriveFile $file): void
    {
        $this->send(fn (): Response => $this->request()
            ->withQueryParameters(['supportsAllDrives' => 'true'])
            ->delete(config()->string('ops_backup.drive.api_url').'/files/'.rawurlencode($file->id)), 'delete an old archive');
    }

    private function request(): PendingRequest
    {
        $this->token ??= $this->tokens->issue($this->credentials());

        return Http::withToken($this->token)->timeout(config()->integer('ops_backup.drive.timeout_seconds'));
    }

    private function credentials(): DriveCredentials
    {
        return $this->credentials ??= DriveCredentials::fromSettings($this->settings);
    }

    /**
     * @param  callable(): Response  $call
     *
     * @throws BackupException
     */
    private function send(callable $call, string $step): Response
    {
        try {
            $response = $call();
        } catch (BackupException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new BackupException('Google Drive did not answer ('.$step.', '.class_basename($exception).').');
        }

        if (! $response->successful()) {
            $reason = $response->json('error.errors.0.reason') ?? $response->json('error.status');

            throw new BackupException('Google Drive refused to '.$step.' (HTTP '.$response->status().(is_string($reason) ? ', '.$reason : '').'); check the folder id and that the account may write into it.');
        }

        return $response;
    }
}
