<?php

declare(strict_types=1);

namespace App\Services\Questions;

use App\Mail\QuestionReceivedMail;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the asker their product question was received (CK-028), in the language they asked in: the e-mail they gave, or the
 * member's address. Nobody to write to, or a mail failure, never undoes the question.
 */
final class QuestionReceivedNotifier
{
    public function send(string $publicId): void
    {
        $row = DB::table('product_questions as q')->leftJoin('users as u', 'u.id', '=', 'q.user_id')->where('q.public_id', $publicId)
            ->first(['q.locale', 'q.question', 'q.asker_email', 'u.email as member_email', 'u.anonymized_at']);

        if ($row === null || $row->anonymized_at !== null) {
            return;
        }

        $email = $row->asker_email ?? $row->member_email;

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            Mail::to($email)->queue(MessageKey::tag(new QuestionReceivedMail((string) $row->locale, (string) $row->question), MessageKey::of('question_received', 'question', $publicId, '1', 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
