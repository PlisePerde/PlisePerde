<?php

declare(strict_types=1);

namespace App\Listeners\Consent;

use App\Models\User;
use App\Services\Consent\ConsentCookie;
use App\Services\Consent\ConsentRecorder;
use App\Services\Identity\AuthGuards;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

/**
 * A cookie choice made before signing in is linked to the member on sign-in, as a new record: the ledger is only ever added
 * to (KVG-13, kvkk-gdpr.md edge case). Choices do not travel between devices.
 */
final readonly class LinkCookieChoiceToMember
{
    public function __construct(private ConsentCookie $cookie, private ConsentRecorder $recorder, private Request $request) {}

    public function handle(Login $event): void
    {
        $id = $this->cookie->id($this->request);

        if ($event->guard === AuthGuards::MEMBER && $id !== null && $event->user instanceof User) {
            $this->recorder->linkToMember($id, $event->user->id);
        }
    }
}
