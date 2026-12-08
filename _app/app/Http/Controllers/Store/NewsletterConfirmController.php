<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Newsletter\Newsletter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The link in the newsletter confirmation mail (IYS-08). The link only shows a page; the POST writes the permission, so a mail
 * scanner that opens the link cannot subscribe anyone.
 */
final readonly class NewsletterConfirmController
{
    public function __construct(private Newsletter $newsletter) {}

    public function show(string $token): View
    {
        return view('store.newsletter-confirm', ['token' => $token, 'state' => $this->newsletter->isValid($token) ? 'ask' : 'bad']);
    }

    public function confirm(Request $request, string $token): View
    {
        return view('store.newsletter-confirm', ['token' => $token, 'state' => $this->newsletter->confirm($token, $request->ip()) ? 'done' : 'bad']);
    }
}
