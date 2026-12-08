<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Privacy\PrivacyRequests;
use Illuminate\Contracts\View\View;

/**
 * The link in a guest's data-request mail (KVKK m. 11): confirming it is the proof that the address is theirs. The link only
 * shows a page; the POST confirms, so a mail scanner that opens the link cannot prove ownership. An unknown, used or expired
 * token gives the same page with a "start again" text.
 */
final readonly class PrivacyRequestVerifyController
{
    public function __construct(private PrivacyRequests $requests) {}

    public function show(string $token): View
    {
        return view('store.privacy-request-verified', ['state' => $this->requests->isVerifiable($token) ? 'ask' : 'bad']);
    }

    public function confirm(string $token): View
    {
        return view('store.privacy-request-verified', ['state' => $this->requests->verify($token) ? 'ok' : 'bad']);
    }
}
