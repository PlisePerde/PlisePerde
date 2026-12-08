<?php

declare(strict_types=1);

namespace App\Services\Legal;

use Illuminate\Support\Facades\DB;

/**
 * Loads source texts (`<document code>.<locale>.txt`) into the system as draft versions awaiting the lawyer (YSL-05, YSL-08).
 * Nothing is approved or published here. A text identical to the newest version of its document and language is skipped,
 * so the import can be repeated. An appendix file is added to the end of its parent text (the withdrawal form belongs to the
 * pre-information form).
 */
final readonly class LegalDraftImporter
{
    public function __construct(private LegalVersionService $versions) {}

    /**
     * @return array{created: list<string>, skipped: list<string>, missing: list<string>}
     */
    public function import(string $directory): array
    {
        $result = ['created' => [], 'skipped' => [], 'missing' => []];

        foreach (glob(rtrim($directory, '/').'/*.txt') ?: [] as $file) {
            if (! preg_match('/^([a-z_]+)\.([a-z]{2})\.txt$/', basename($file), $parts) || isset(LegalAppendices::PARENTS[$parts[1]])) {
                continue;
            }

            [, $code, $locale] = $parts;
            $label = $code.'.'.$locale;
            $documentId = DB::table('legal_documents')->where('code_key', $code)->value('id');

            if ($documentId === null) {
                $result['missing'][] = $label;

                continue;
            }

            $body = $this->body($directory, $code, $locale, (string) file_get_contents($file));
            $latest = DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', $locale)->orderByDesc('version_no')->first();

            if ($latest !== null && $latest->content_hash === hash('sha256', $body)) {
                $result['skipped'][] = $label;

                continue;
            }

            $this->versions->createDraft((int) $documentId, $locale, $body);
            $result['created'][] = $label;
        }

        return $result;
    }

    private function body(string $directory, string $code, string $locale, string $text): string
    {
        $body = trim($text);

        foreach (array_keys(LegalAppendices::PARENTS, $code, true) as $appendix) {
            $path = rtrim($directory, '/')."/{$appendix}.{$locale}.txt";

            if (is_file($path)) {
                $body .= "\n\n".trim((string) file_get_contents($path));
            }
        }

        return $body;
    }
}
