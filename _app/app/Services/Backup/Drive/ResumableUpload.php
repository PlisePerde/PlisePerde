<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Services\Backup\BackupException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends one file to a Drive resumable upload session in chunks (developers.google.com/workspace/drive/api/guides/manage-uploads):
 * every chunk is a PUT with `Content-Range: bytes first-last/total`; 308 means "go on" and its `Range` header says how
 * far Google got; 200 or 201 ends the upload with the file resource. After a network error or a 5xx answer the
 * session is asked where it stands (`Content-Range: bytes * /total`) and the upload continues from there, at most
 * `ops_backup.drive.chunk_retries` times in a row. 404 means the session is gone; any other 4xx is final.
 */
final readonly class ResumableUpload
{
    private const int RESUME_INCOMPLETE = 308;

    public function __construct(private string $sessionUri, private string $localPath, private int $size, private string $mime) {}

    /**
     * @return string the id of the created file
     *
     * @throws BackupException
     */
    public function run(): string
    {
        $handle = fopen($this->localPath, 'rb');

        if ($handle === false) {
            throw new BackupException('The archive could not be opened for the Google Drive upload.');
        }

        try {
            return $this->sendChunks($handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function sendChunks($handle): string
    {
        $offset = 0;
        $failures = 0;
        $chunkBytes = config()->integer('ops_backup.drive.chunk_bytes');

        while (true) {
            $response = $failures === 0 ? $this->putChunk($handle, $offset, $chunkBytes) : $this->askStatus();

            if ($response instanceof Response && in_array($response->status(), [200, 201], true)) {
                return $this->fileId($response);
            }

            if ($response instanceof Response && $response->status() === self::RESUME_INCOMPLETE) {
                $offset = $this->receivedBytes($response);
                // Everything arrived but Google has not closed the session yet: ask again instead of sending nothing.
                $failures = $offset < $this->size ? 0 : $failures + 1;

                if ($failures <= config()->integer('ops_backup.drive.chunk_retries')) {
                    continue;
                }

                throw new BackupException('Google Drive did not finish the upload.');
            }

            if ($response instanceof Response && $response->clientError()) {
                throw new BackupException($response->status() === 404
                    ? 'The Google Drive upload session expired; the upload must start again.'
                    : 'Google Drive refused the upload (HTTP '.$response->status().').');
            }

            if (++$failures > config()->integer('ops_backup.drive.chunk_retries')) {
                throw new BackupException('The Google Drive upload was interrupted and could not be resumed.');
            }
        }
    }

    /**
     * @param  resource  $handle
     */
    private function putChunk($handle, int $offset, int $chunkBytes): ?Response
    {
        fseek($handle, $offset);
        $chunk = (string) fread($handle, max(1, min($chunkBytes, $this->size - $offset)));
        $last = $offset + strlen($chunk) - 1;

        return $this->put($chunk, 'bytes '.$offset.'-'.$last.'/'.$this->size);
    }

    private function askStatus(): ?Response
    {
        return $this->put('', 'bytes */'.$this->size);
    }

    /**
     * @return Response|null null when the request itself failed (network)
     */
    private function put(string $body, string $range): ?Response
    {
        try {
            return Http::withoutRedirecting()
                ->timeout(config()->integer('ops_backup.drive.timeout_seconds'))
                ->withHeaders(['Content-Range' => $range])
                ->withBody($body, $this->mime)
                ->put($this->sessionUri);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The next byte to send: one past the end of the `Range: bytes=0-N` header, or zero when Google has nothing yet.
     */
    private function receivedBytes(Response $response): int
    {
        return preg_match('/bytes=0-(\d+)/', $response->header('Range'), $match) === 1 ? (int) $match[1] + 1 : 0;
    }

    private function fileId(Response $response): string
    {
        $id = $response->json('id');

        if (! is_string($id) || $id === '') {
            throw new BackupException('Google Drive finished the upload without a file id.');
        }

        return $id;
    }
}
