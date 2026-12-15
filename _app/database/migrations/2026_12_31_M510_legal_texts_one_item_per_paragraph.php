<?php

declare(strict_types=1);

use App\Enums\StaffRole;
use App\Services\Legal\LegalVersionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The KVKK notice and the membership agreement held their lettered items ("a) … b) …") and numbered clauses ("2.1. … 2.2. …") in one
 * paragraph each, split only by line breaks: 115–240 words in a block (owner's Ahrefs audit, 15.12.2026: "paragraphs too long", "low
 * readability"). A published text never changes in place (YSL-11), so each language gets a new version in which every line of such a
 * paragraph is a paragraph of its own; not a word changes. The paragraphs are picked by position, the same in every language, so the
 * five texts keep one structure. Owner's decision, 15.12.2026: publish now; members are told once per text (YSL-18a).
 */
return new class extends Migration
{
    /** The texts to rebuild. */
    private const array DOCUMENTS = ['kvkk_notice', 'terms_of_use'];

    /** A paragraph longer than this in any language has its lines split in all of them. */
    private const int LONG_PARAGRAPH_WORDS = 100;

    /** The owner names the approver without a title (15.12.2026). */
    private const string APPROVER_NAME = 'Mehmet A. KARAOĞLU';

    private const string APPROVAL_NOTE = 'Yalnız paragraf bölünmesi; kelimeler hukukçu onaylı önceki sürümle aynı.';

    private const string PARAGRAPH = '#<p\b[^>]*>(.*?)</p>#s';

    public function up(): void
    {
        foreach (self::DOCUMENTS as $code) {
            $documentId = DB::table('legal_documents')->where('code_key', $code)->value('id');

            if ($documentId === null) {
                continue;
            }

            $published = DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('status', 'published')->pluck('body', 'locale')->map(strval(...))->all();
            $long = $this->longPositions($published);

            foreach ($published as $locale => $body) {
                $split = $this->split($body, $long);

                if ($split !== $body) {
                    $this->publish((int) $documentId, (string) $locale, $split, $this->approver());
                }
            }
        }
    }

    public function down(): void
    {
        // A published version is never withdrawn by a rollback (YSL-11); the previous one stays in the version history.
    }

    /**
     * @param  array<string, string>  $bodies
     * @return list<int>
     */
    private function longPositions(array $bodies): array
    {
        $positions = [];

        foreach ($bodies as $body) {
            preg_match_all(self::PARAGRAPH, $body, $paragraphs);

            foreach ($paragraphs[1] as $position => $inner) {
                if (str_contains($inner, '<br') && count(preg_split('/\s+/u', trim(strip_tags($inner)), -1, PREG_SPLIT_NO_EMPTY) ?: []) > self::LONG_PARAGRAPH_WORDS) {
                    $positions[$position] = $position;
                }
            }
        }

        return array_values($positions);
    }

    /**
     * @param  list<int>  $positions
     */
    private function split(string $body, array $positions): string
    {
        $index = -1;

        return (string) preg_replace_callback(self::PARAGRAPH, static function (array $paragraph) use (&$index, $positions): string {
            $index++;

            return in_array($index, $positions, true) ? (string) preg_replace('#\s*<br\s*/?>\s*#', "</p>\n<p>", $paragraph[0]) : $paragraph[0];
        }, $body);
    }

    /**
     * The staff account that records the approval in the panel's name (an admin, else a super admin); a text to publish without one
     * stops the migration rather than marking it done.
     */
    private function approver(): int
    {
        foreach ([StaffRole::Admin, StaffRole::SuperAdmin] as $role) {
            $id = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', $role->value)->orderBy('model_has_roles.model_id')->value('model_has_roles.model_id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        throw new RuntimeException('M510 found no admin or super admin account to record the approval of the new legal versions.');
    }

    private function publish(int $documentId, string $locale, string $body, int $approver): void
    {
        $versions = app(LegalVersionService::class);
        $id = $versions->createDraft($documentId, $locale, $body);
        $versions->submitForReview($id);
        $versions->recordApproval($id, $approver, self::APPROVER_NAME, null, self::APPROVAL_NOTE);
        $versions->publish($id);
    }
};
