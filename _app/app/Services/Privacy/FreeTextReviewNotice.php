<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Reviews and questions are free text that may name a person; after an account is deleted staff who may see personal data are
 * asked to read them (data-retention.md §4.1, Q-106). The notice names no one, only the account's public id.
 */
final readonly class FreeTextReviewNotice
{
    private const string PERMISSION = 'view_personal_data';

    public function __construct(private StaffInbox $inbox) {}

    public function send(User $erased): void
    {
        $count = DB::table('reviews')->where('user_id', $erased->id)->count() + DB::table('product_questions')->where('user_id', $erased->id)->count()
            + DB::table('store_reviews')->where('user_id', $erased->id)->count();

        if ($count === 0) {
            return;
        }

        try {
            $notice = new StaffNotice(trans_choice('privacy_request.staff.review_free_text', $count, ['count' => $count, 'reference' => $erased->public_id], 'tr'), StaffNoticeLevel::Warning);

            foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $staff) {
                if ($staff->can(self::PERMISSION)) {
                    $this->inbox->deliver($staff, $notice);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
