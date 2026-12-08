<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Settings\GeneralSettings;
use App\Settings\SecuritySettings;
use Illuminate\Http\Response;

/**
 * RFC 9116 security.txt built from settings (SR-30).
 */
final class SecurityTxtController
{
    public function __invoke(SecuritySettings $security, GeneralSettings $general): Response
    {
        // RFC 9116 makes Contact mandatory; without one there is no valid file to serve.
        abort_if(trim($security->security_contact) === '', 404);

        $body = implode("\n", [
            'Contact: mailto:'.$security->security_contact,
            'Expires: '.now()->addDays(config()->integer('seo.security_txt.expires_days'))->utc()->format('Y-m-d\TH:i:s\Z'),
            'Canonical: '.rtrim($general->site_url, '/').'/.well-known/security.txt',
            'Preferred-Languages: '.implode(', ', config()->array('seo.security_txt_languages')),
        ])."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
