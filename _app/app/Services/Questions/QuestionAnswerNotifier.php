<?php

declare(strict_types=1);

namespace App\Services\Questions;

use App\Mail\QuestionAnsweredMail;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Routing\ProductAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the asker that their question was answered (YRM-42), in the language they asked in: the e-mail they gave, or the
 * member's address. A deleted account or a missing address gets nothing, and a mail failure never undoes the answer.
 */
final readonly class QuestionAnswerNotifier
{
    public function __construct(private ProductAddress $addresses, private MemberNews $news) {}

    public function send(string $publicId): void
    {
        $row = DB::table('product_questions as q')->leftJoin('users as u', 'u.id', '=', 'q.user_id')->where('q.public_id', $publicId)
            ->first(['q.locale', 'q.user_id', 'q.product_id', 'q.question', 'q.answer', 'q.asker_email', 'u.email as member_email', 'u.anonymized_at']);

        if ($row === null || $row->answer === null || $row->anonymized_at !== null) {
            return;
        }

        $this->news->questionAnswered($row->user_id === null ? null : (int) $row->user_id, $publicId, $this->addresses->absolute((int) $row->product_id, (string) $row->locale));

        $email = $row->asker_email ?? $row->member_email;

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            $mail = new QuestionAnsweredMail((string) $row->locale, (string) $row->question, (string) $row->answer, $this->addresses->absolute((int) $row->product_id, (string) $row->locale));
            Mail::to($email)->queue(MessageKey::tag($mail, MessageKey::of('question_answered', 'question', $publicId, '1', 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
