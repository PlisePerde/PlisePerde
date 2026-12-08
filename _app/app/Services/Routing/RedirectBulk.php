<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Exceptions\Routing\RedirectImportException;
use App\Exceptions\Routing\RedirectLoopException;
use App\Models\Redirect;
use App\Rules\OpensOrRedirects;
use App\Rules\SitePath;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use App\ValueObjects\ResolvedRedirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Many redirects at once and the whole list as a file (BW-04). A pasted list is written by the same rules as the form, in
 * one transaction: one refused line writes nothing and every refused line is named.
 */
final readonly class RedirectBulk
{
    private const array STATUSES = [301, 302, ResolvedRedirect::GONE];

    public function __construct(private RedirectManager $redirects, private LiveAddresses $live, private AdminPath $adminPath) {}

    /**
     * @param  string  $text  one `source;target;status` per line; the status may be left out (301), a 410 has no target
     * @return int redirects written
     *
     * @throws RedirectImportException
     */
    public function write(string $text, ?int $userId): int
    {
        $errors = [];
        $written = 0;

        DB::transaction(function () use ($text, $userId, &$errors, &$written): void {
            foreach (preg_split('/\R/', $text) ?: [] as $index => $line) {
                if (trim($line) === '') {
                    continue;
                }

                $error = $this->writeLine(array_map(trim(...), explode(';', $line)), $userId);

                if ($error === null) {
                    $written++;
                } else {
                    $errors[$index + 1] = $error;
                }
            }

            if ($errors !== [] || $written === 0) {
                throw new RedirectImportException($errors);
            }
        });

        return $written;
    }

    public function csv(): string
    {
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('The temporary export stream could not be opened.');
        }

        CsvFile::begin($stream);
        fputcsv($stream, ['source', 'target', 'status', 'reason', 'hits', 'expires_at'], ';', '"', '');

        foreach (Redirect::query()->orderBy('id')->lazyById(500) as $redirect) {
            fputcsv($stream, SpreadsheetText::row([(string) $redirect->source_path, (string) $redirect->target_path, (int) $redirect->status_code, (string) $redirect->getAttribute('reason'), (int) $redirect->hit_count, (string) $redirect->getAttribute('expires_at')]), ';', '"', '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /**
     * @param  list<string>  $parts
     * @return string|null the reason code of a refused line
     */
    private function writeLine(array $parts, ?int $userId): ?string
    {
        $source = $parts[0] ?? '';
        $target = $parts[1] ?? '';
        $status = ($parts[2] ?? '') === '' ? 301 : (int) $parts[2];
        $admin = '/'.trim($this->adminPath->current(), '/');

        if (count($parts) > 3 || ! in_array($status, self::STATUSES, true)) {
            return 'format';
        }

        if (Validator::make(['path' => $source], ['path' => ['required', 'max:512', new SitePath]])->fails() || $source === $admin || str_starts_with($source, $admin.'/')) {
            return 'source';
        }

        if ($this->live->isContent($source)) {
            return 'live_source';
        }

        if (Redirect::query()->where('source_path', $source)->exists()) {
            return 'duplicate';
        }

        if ($status !== ResolvedRedirect::GONE && Validator::make(['path' => $target], ['path' => ['required', 'max:512', 'different:source', new SitePath, new OpensOrRedirects]])->fails()) {
            return 'target';
        }

        try {
            $this->redirects->save(null, ['source_path' => $source, 'target_path' => $status === ResolvedRedirect::GONE ? null : $target, 'status_code' => $status, 'reason' => 'manual', 'created_by_user_id' => $userId]);
        } catch (RedirectLoopException) {
            return 'loop';
        }

        return null;
    }
}
