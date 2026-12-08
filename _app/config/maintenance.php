<?php

declare(strict_types=1);
use App\Filament\Auth\AdminLogin;
use App\Filament\Customer\Auth\CustomerLogin;
use Filament\Auth\Pages\Login;

return [
    /**
     * Contact details the error pages show when the settings cannot be read (database down, ERR-03). Empty until the operator
     * sets the STORE_FALLBACK_* keys; the pages then show no contact block.
     */
    'fallback_contact' => [
        'phone_display' => env('STORE_FALLBACK_PHONE_DISPLAY'),
        'phone_e164' => env('STORE_FALLBACK_PHONE_E164'),
        'whatsapp_e164' => env('STORE_FALLBACK_WHATSAPP_E164'),
        'email' => env('STORE_FALLBACK_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Staff access during maintenance (Q-115, user decision 27.11.2026)
    |--------------------------------------------------------------------------
    | A signed-in admin or staff member browses the site and the panel while visitors get 503 + Retry-After (CRW-10).
    | The session starts after the maintenance check, so the check trusts a signed bypass cookie that only staff
    | receive and then confirms the session once the request has run.
    |
    | `refresh_below_minutes`: the bypass cookie (the framework's, 12 hours) is renewed when less than this is left.
    | `login_pass_minutes`: how long the sign-in form of an open path may post to Livewire.
    | `login_components`: the Livewire components (sign-in forms) the login pass may update; any other component gets the 503 page.
    | `open_paths`: further paths that stay reachable; the admin panel and customer panel sign-in path (`urls.customer_panel.login`) always are, so staff can sign in.
    | `staff_panel`: the Filament panel whose access rule defines "staff".
    */

    'refresh_below_minutes' => 360,
    'login_pass_cookie' => 'maintenance_login',
    'login_pass_minutes' => 30,
    'login_components' => [
        AdminLogin::class,
        Login::class,
        CustomerLogin::class,
    ],
    // Provider webhooks keep writing to their inbox while the shop is closed (security.md, deployment.md).
    'open_paths' => ['webhooks'],
    // Store pages (config/store_pages.php keys) a customer returns to from the bank; they stay open so a started payment shows its result.
    'payment_return_pages' => ['order.thanks', 'card.payment'],
    'staff_panel' => 'admin',
    'prerender_view' => 'errors::503',
];
