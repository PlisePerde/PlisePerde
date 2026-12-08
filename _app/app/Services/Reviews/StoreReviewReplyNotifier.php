<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Mail\StoreReviewReplyMail;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Routing\StorePages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the author of a store review that the shop answered it (AD-01), in the review's language. The address is the member's,
 * or the order contact's. A deleted account and a missing address get nothing, and a mail failure never undoes the answer.
 */
final readonly class StoreReviewReplyNotifier
{
    public function __construct(private StorePages $pages, private MemberNews $news) {}

    public function send(string $publicId): void
    {
        $row = DB::table('store_reviews as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('order_contacts as c', 'c.order_id', '=', 'r.order_id')
            ->where('r.public_id', $publicId)
            ->first(['r.locale', 'r.user_id', 'r.admin_reply', 'u.email as member_email', 'u.anonymized_at', 'c.email as contact_email']);

        if ($row === null || $row->admin_reply === null || $row->anonymized_at !== null) {
            return;
        }

        $this->news->storeReviewReply($row->user_id === null ? null : (int) $row->user_id, $publicId, (string) $row->admin_reply, $this->pages->url('store.reviews', [], (string) $row->locale));

        $email = $row->member_email ?? $row->contact_email;

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            $mail = new StoreReviewReplyMail((string) $row->locale, (string) $row->admin_reply, $this->pages->url('store.reviews', [], (string) $row->locale));
            // Each changed answer is its own message; the text names the step.
            Mail::to($email)->queue(MessageKey::tag($mail, MessageKey::of('store_review_reply', 'store_review', $publicId, sha1((string) $row->admin_reply), 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
