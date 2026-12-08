<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Enums\MessageChannel;
use App\Services\Messaging\Unsubscribe;
use App\Services\Reviews\ReviewInvitePreference;
use App\Services\Routing\SignedPath;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * One-click opt-out from commercial messages without signing in. The signed GET only shows the question, so a mail
 * scanner cannot unsubscribe anyone; the POST (also what the List-Unsubscribe-Post header sends) withdraws.
 */
final readonly class UnsubscribeController
{
    public function __construct(private Unsubscribe $unsubscribe) {}

    public function show(Request $request): View
    {
        abort_unless(SignedPath::isValid($request), 403);
        $target = $this->knownTarget($request);
        abort_if($target === null, 404);

        return view('store.unsubscribe', ['done' => false, 'invitesOnly' => $target['channel'] === ReviewInvitePreference::CHANNEL]);
    }

    public function withdraw(Request $request): View
    {
        abort_unless(SignedPath::isValid($request), 403);
        $target = $this->knownTarget($request);
        abort_if($target === null, 404);

        $this->unsubscribe->withdraw($target['channel'], $target['recipient']);

        return view('store.unsubscribe', ['done' => true, 'invitesOnly' => $target['channel'] === ReviewInvitePreference::CHANNEL]);
    }

    /**
     * @return array{channel: string, recipient: string}|null
     */
    private function knownTarget(Request $request): ?array
    {
        $target = $this->unsubscribe->target($request);

        return $target !== null && in_array($target['channel'], [...MessageChannel::values(), ReviewInvitePreference::CHANNEL], true) && $target['recipient'] !== '' ? $target : null;
    }
}
