<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Models\User;
use App\Services\Identity\EmailVerification;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\CustomerPanelPaths;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;

/**
 * The signed link in the verification message (MUS-13). It names the member by public id, never by the internal id the panel's own
 * link would carry (PM-03). Only the signed-in member the link was made for can use it.
 */
final readonly class VerifyEmailLinkController
{
    /** "{public id}-{sha1 of the address}": one signed identifier behind one fixed segment (URL-70). */
    public const string TOKEN_PATTERN = '[0-9A-Z]{26}-[a-f0-9]{40}';

    public function __construct(private EmailVerification $verification, private CustomerPanelPaths $paths, private ContentUrl $urls) {}

    public function __invoke(string $token): RedirectResponse
    {
        [$publicId, $hash] = explode('-', $token, 2);
        $user = Filament::auth()->user();

        abort_unless($user instanceof User && hash_equals((string) $user->public_id, $publicId), 403);
        abort_unless($this->verification->verifyLink($user, $hash), 403);

        // Without a remembered page the member lands on the shop's home page in the language of the link.
        $locale = $this->paths->locale();

        return redirect()->intended($locale === $this->paths->defaultLocale() ? Filament::getUrl() : $this->urls->home($locale));
    }
}
