<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\LegalVersionStatus;
use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Proves that no published or retired legal text was changed in place: its body must still give the stored SHA-256
 * (YSL-10, YSL-11, schema/content.md). A mismatch is logged and the staff who publish legal texts are told.
 */
final readonly class LegalContentCheck
{
    private const string PERMISSION = 'publish_legal_page';

    public function __construct(private StaffInbox $inbox) {}

    /**
     * @return list<int> ids of the versions whose text no longer matches
     */
    public function mismatches(): array
    {
        $broken = [];

        DB::table('legal_document_versions')->whereIn('status', [LegalVersionStatus::Published->value, LegalVersionStatus::Retired->value])
            ->orderBy('id')->select(['id', 'body', 'content_hash'])->chunkById(200, static function ($rows) use (&$broken): void {
                foreach ($rows as $row) {
                    if (! hash_equals((string) $row->content_hash, hash('sha256', (string) $row->body))) {
                        $broken[] = (int) $row->id;
                    }
                }
            });

        return $broken;
    }

    /**
     * @param  list<int>  $broken
     */
    public function alert(array $broken): void
    {
        if ($broken === []) {
            return;
        }

        Log::critical('legal.content_hash_mismatch', ['version_ids' => $broken]);
        $notice = new StaffNotice((string) __('admin.legal.hash_mismatch', ['count' => count($broken)], 'tr'), StaffNoticeLevel::Danger);

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if ($user->can(self::PERMISSION)) {
                $this->inbox->deliver($user, $notice);
            }
        }
    }
}
