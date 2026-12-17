<?php

declare(strict_types=1);

use App\Enums\StaffRole;
use App\Services\Legal\LegalVersionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The English KVKK notice read as "low readability" in the owner's Semrush audit (16.12.2026): sentences of 20 to 74 words. The new
 * text splits them into short ones, puts the collection channels, the complaint cases and the GDPR rights into lists, and keeps every
 * placeholder, item letter, section heading and article reference. A published text never changes in place (YSL-11), so this is a new
 * version. Owner's decision, 16.12.2026: publish without a lawyer's review; the approval row says so instead of naming a lawyer.
 * Only English changes, and the notice to members follows the Turkish text alone (`legal.member_notice_locale`).
 */
return new class extends Migration
{
    private const string DOCUMENT = 'kvkk_notice';

    private const string LOCALE = 'en';

    private const string BODY_FILE = 'seeders/data/legal/kvkk-notice-en-plain.html';

    private const string APPROVER_NAME = 'Site sahibi (hukukçu onayı yok)';

    private const string APPROVAL_NOTE = 'Hukukçu onayı alınmadı; site sahibinin 16.12.2026 talimatıyla sade dil düzenlemesi. Hükümler, atıflar ve yer tutucular önceki sürümle aynı.';

    public function up(): void
    {
        $documentId = DB::table('legal_documents')->where('code_key', self::DOCUMENT)->value('id');

        if ($documentId === null) {
            return;
        }

        $body = (string) file_get_contents(database_path(self::BODY_FILE));
        $published = DB::table('legal_document_versions')->where('legal_document_id', $documentId)->where('locale', self::LOCALE)->where('status', 'published')->value('body');

        // Run twice, or on a database that already has this text, it publishes nothing.
        if (is_string($published) && trim($published) === trim($body)) {
            return;
        }

        $versions = app(LegalVersionService::class);
        $id = $versions->createDraft((int) $documentId, self::LOCALE, $body);
        $versions->submitForReview($id);
        $versions->recordApproval($id, $this->approver(), self::APPROVER_NAME, null, self::APPROVAL_NOTE);
        $versions->publish($id);
    }

    public function down(): void
    {
        // A published version is never withdrawn by a rollback (YSL-11); the previous one stays in the version history.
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

        throw new RuntimeException('M532 found no admin or super admin account to record the approval of the new English KVKK notice.');
    }
};
