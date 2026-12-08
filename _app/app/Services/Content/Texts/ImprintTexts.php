<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Enums\LegalVersionStatus;
use App\Services\Legal\LegalVersionService;
use App\Services\Legal\PlaceholderApproval;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the published lorem ipsum stand-in of the imprint with a text made of the seller placeholders. Only that stand-in is
 * replaced. The new version keeps the "not approved by a lawyer" mark, so the launch check still stops go-live until a lawyer
 * has approved it; no other legal text is touched.
 */
final readonly class ImprintTexts
{
    private const string DOCUMENT = 'imprint';

    private const string STAND_IN = 'Lorem ipsum';

    public function __construct(private TextDocuments $documents, private LegalVersionService $versions) {}

    public function apply(TextReport $report, bool $dryRun): void
    {
        $documentId = DB::table('legal_documents')->where('code_key', self::DOCUMENT)->value('id');

        if ($documentId === null) {
            $report->skipped('imprint: no legal document');

            return;
        }

        /** @var array<string, string> $texts */
        $texts = $this->documents->load('imprint');

        foreach ($texts as $locale => $body) {
            $published = $this->versions->publishedText((int) $documentId, $locale);

            if ($published === $body) {
                $report->unchanged();
            } elseif ($published === null || ! str_contains($published, self::STAND_IN)) {
                $report->skipped("imprint [{$locale}]: no stand-in text published, kept");
            } else {
                $report->written("imprint [{$locale}]");

                if (! $dryRun) {
                    $this->publish((int) $documentId, $locale, $body);
                }
            }
        }
    }

    private function publish(int $documentId, string $locale, string $body): void
    {
        DB::transaction(function () use ($documentId, $locale, $body): void {
            $versionId = $this->versions->createDraft($documentId, $locale, $body, 'ai');
            DB::table('legal_document_versions')->where('id', $versionId)->update([
                'status' => LegalVersionStatus::Approved->value, 'approver_name' => PlaceholderApproval::APPROVER,
                'approval_note' => $this->approvalNote(), 'approved_at' => now(), 'updated_at' => now(),
            ]);
            $this->versions->publish($versionId);
        });
    }

    private function approvalNote(): string
    {
        /** @var array{imprint_approval_note: string} $extras */
        $extras = $this->documents->load('extras');

        return $extras['imprint_approval_note'];
    }
}
