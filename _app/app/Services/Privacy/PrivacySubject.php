<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Models\PrivacyRequest;
use App\Models\User;
use App\Services\Identity\EmailKey;

/**
 * The account a data-subject request is about: the member who made it, or the account that holds the address a guest wrote.
 */
final class PrivacySubject
{
    public function account(PrivacyRequest $request): ?User
    {
        if ($request->user_id !== null) {
            return User::query()->find($request->user_id);
        }

        return $request->contact_email === null ? null : User::query()->where('email_key', EmailKey::of($request->contact_email))->first();
    }
}
