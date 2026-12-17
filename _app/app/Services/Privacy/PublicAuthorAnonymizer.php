<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Reviews\ReviewCache;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Reviews, store reviews and product questions of a deleted account stay published under one anonymous name and lose the
 * asker's e-mail (YRM-50, MUS-88). A review written from the invitation of the member's own order counts as the member's,
 * and so does a question asked with the member's verified e-mail.
 */
final readonly class PublicAuthorAnonymizer
{
    public function __construct(private ReviewCache $cache) {}

    /**
     * @return array<string, int> table name => rows renamed
     */
    public function anonymize(User $user): array
    {
        $name = (string) __('customer.privacy.anonymous_author');
        $own = static fn (Builder $query): Builder => $query->where('user_id', $user->id)->orWhereIn('order_id', DB::table('orders')->where('user_id', $user->id)->select('id'));

        $renamed = [
            'reviews' => DB::table('reviews')->where($own)->update(['author_display_name' => $name]),
            'store_reviews' => DB::table('store_reviews')->where($own)->update(['author_display_name' => $name]),
        ];

        $verifiedEmail = $user->email_verified_at === null ? null : (string) $user->email;
        $renamed['product_questions'] = DB::table('product_questions')->where(static function (Builder $query) use ($user, $verifiedEmail): void {
            $query->where('user_id', $user->id);

            if ($verifiedEmail !== null) {
                // A guest question without an account keeps its e-mail requirement, so the member id takes the e-mail's place.
                // Question e-mails are stored lower-cased (ProductQuestionService::ask).
                $query->orWhere('asker_email', EmailKey::of($verifiedEmail));
            }
        })->update(['user_id' => $user->id, 'asker_email' => null, 'asker_display_name' => $name]);

        // Questions from the FAQ search carry no account; the verified address is the only link to the member (spec 097).
        $renamed['faq_questions'] = $verifiedEmail === null ? 0 : DB::table('faq_questions')->where('asker_email', EmailKey::of($verifiedEmail))
            ->update(['asker_email' => null, 'asker_name' => $name, 'updated_at' => now()]);

        $this->cache->pagesChanged();

        return $renamed;
    }
}
