<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Removes the two defects of old stored contract copies (TD-013, TD-119, TD-145): the staff-only "draft text" line and a doubled full stop.
 * A copy whose PDF was already issued is the evidence of what was sent, so it is only reported unless staff ask to include it; then the PDF
 * is rebuilt from the cleaned text on its next download. Changed copies get their SHA-256 recomputed and every change is written to the audit log.
 */
final readonly class StoredCopyCleaner
{
    private const string DOUBLE_STOP = '/(?<![.…])\.\.(?!\.)/u';

    public function __construct(private AuditLogger $audit) {}

    /**
     * @return array{changed: list<int>, kept_as_evidence: list<int>} acceptance ids; nothing is written unless $apply
     */
    public function clean(bool $apply, bool $includeIssued = false): array
    {
        $changed = [];
        $evidence = [];

        DB::table('order_legal_acceptances')->whereNotNull('rendered_html')->orderBy('id')->each(function (object $row) use ($apply, $includeIssued, &$changed, &$evidence): void {
            $html = (string) $row->rendered_html;
            $clean = $this->cleaned($html);

            if ($clean === $html) {
                return;
            }

            if ($row->rendered_pdf_path !== null && ! $includeIssued) {
                $evidence[] = (int) $row->id;

                return;
            }

            $changed[] = (int) $row->id;

            if ($apply) {
                DB::table('order_legal_acceptances')->where('id', $row->id)->update(['rendered_html' => $clean, 'rendered_hash' => hash('sha256', $clean), 'rendered_pdf_path' => null, 'rendered_pdf_hash' => null]);
                $this->audit->record('legal', 'stored_copy_cleaned', 'Draft notice or doubled full stop removed from a stored legal copy', ['acceptance_id' => (int) $row->id, 'order_id' => (int) $row->order_id]);
            }
        });

        return ['changed' => $changed, 'kept_as_evidence' => $evidence];
    }

    public function cleaned(string $html): string
    {
        $html = LegalPlaceholders::withoutDraftNotice($html);
        $markers = array_map(static fn (mixed $marker): string => preg_quote((string) $marker, '/'), (array) config('legal.draft_notice_markers', []));

        if ($markers !== []) {
            $html = (string) preg_replace('/<(p|div|h[1-6]|li)\b[^>]*>[^<]*(?:'.implode('|', $markers).')[^<]*<\/\1>\s*/u', '', $html);
        }

        return (string) preg_replace(self::DOUBLE_STOP, '.', $html);
    }
}
