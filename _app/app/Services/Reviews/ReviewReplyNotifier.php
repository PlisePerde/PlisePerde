<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Mail\ReviewReplyMail;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Routing\ProductAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the author of a review that the shop answered it (YRM-18), in the review's language. The address is the member's, or
 * the order contact's for a review written from the invitation. A deleted account and a missing address get nothing, and a
 * mail failure never undoes the saved answer.
 */
final readonly class ReviewReplyNotifier
{
    public function __construct(private ProductAddress $addresses, private MemberNews $news) {}

    public function send(int $reviewId): void
    {
        $row = DB::table('reviews as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('order_contacts as c', 'c.order_id', '=', 'r.order_id')
            ->where('r.id', $reviewId)
            ->first(['r.locale', 'r.product_id', 'r.public_id', 'r.user_id', 'r.admin_reply', 'u.email as member_email', 'u.anonymized_at', 'c.email as contact_email']);

        if ($row === null || $row->admin_reply === null || $row->anonymized_at !== null) {
            return;
        }

        $this->news->reviewReply($row->user_id === null ? null : (int) $row->user_id, (string) $row->public_id, (string) $row->admin_reply, $this->addresses->absolute((int) $row->product_id, (string) $row->locale));

        $email = $row->member_email ?? $row->contact_email;

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            $mail = new ReviewReplyMail((string) $row->locale, (string) $row->admin_reply, $this->addresses->absolute((int) $row->product_id, (string) $row->locale));
            // Each changed answer is its own message (YRM-18); the text names the step.
            Mail::to($email)->queue(MessageKey::tag($mail, MessageKey::of('review_reply', 'review', (string) $row->public_id, sha1((string) $row->admin_reply), 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
