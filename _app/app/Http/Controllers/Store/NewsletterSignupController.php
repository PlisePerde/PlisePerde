<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Actions\Newsletter\RequestNewsletterSignup;
use App\Http\Requests\Store\NewsletterSignupRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The footer newsletter form without JavaScript (IYS-08). A technical form endpoint, so it has no trailing slash; it goes back to
 * the page the form stood on, where the footer shows the answer. With JavaScript the Livewire form answers in place instead.
 */
final readonly class NewsletterSignupController
{
    public function __construct(private RequestNewsletterSignup $signup) {}

    public function __invoke(NewsletterSignupRequest $request): RedirectResponse
    {
        $back = redirect()->to($request->returnAddress());

        if ($request->botTrapped()) {
            return $back->with('newsletter_sent', true);
        }

        $failure = $this->signup->handle((string) $request->validated('email'), (string) $request->validated('locale'), $request->ip());

        return $failure === null ? $back->with('newsletter_sent', true) : $back->with('newsletter_failure', $failure)->withInput($request->only('email'));
    }
}
