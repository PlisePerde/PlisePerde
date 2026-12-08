<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Enums\CustomerNavigationGroup;
use App\Filament\Customer\Auth\CustomerEmailVerification;
use App\Filament\Customer\Auth\CustomerLogin;
use App\Filament\Customer\Auth\CustomerRegister;
use App\Filament\Customer\Auth\CustomerRequestPasswordReset;
use App\Filament\Customer\Auth\CustomerResetPassword;
use App\Filament\Customer\Pages\Account;
use App\Filament\Customer\Pages\Addresses;
use App\Filament\Customer\Pages\Appointments;
use App\Filament\Customer\Pages\Invoices;
use App\Filament\Customer\Pages\Orders;
use App\Filament\Customer\Pages\PersonalData;
use App\Filament\Customer\Pages\Profile;
use App\Filament\Customer\Pages\Returns;
use App\Filament\Customer\Pages\Reviews;
use App\Filament\Customer\Pages\Security;
use App\Filament\Customer\Pages\ServiceRequests;
use App\Filament\Customer\Pages\StockAlerts;
use App\Filament\Customer\Pages\Windows;
use App\Http\Controllers\Customer\RetiredEmailVerificationController;
use App\Http\Controllers\Customer\VerifyEmailLinkController;
use App\Http\Middleware\AddNoIndexHeader;
use App\Http\Middleware\ApplySessionLifetime;
use App\Livewire\Panels\MemberNotifications;
use App\Services\Appearance\BrandColour;
use App\Services\Identity\AuthGuards;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Seo\StoreHead;
use App\Settings\GeneralSettings;
use App\Settings\SecuritySettings;
use Filament\Actions\Action;
use Filament\Auth\Http\Controllers\EmailVerificationController;
use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\CompactTheme\CompactThemePlugin;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\SharpTheme\SharpThemePlugin;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Customer panel (docs/06-panels/customer-panel.md), one per language (ADR-0754): prefix-less URLs in the main language
 * (/hesabim/, /giris/ …), the language code and translated names in every other one (/en/my-account/, /en/sign-in/ …), private
 * and noindex, no service worker. It has no dashboard at "/" because the storefront owns the root (CP-01…CP-05, CP-13, CP-14).
 */
final class CustomerPanelProvider extends PanelProvider
{
    public function register(): void
    {
        // The main language first (`panel()`), then one panel per further language.
        parent::register();

        foreach (array_slice(app(CustomerPanelPaths::class)->locales(), 1) as $locale) {
            Filament::registerPanel(fn (): Panel => $this->localizedPanel(Panel::make(), $locale));
        }

        $this->app->bind(EmailVerificationController::class, RetiredEmailVerificationController::class);
        $this->app->booted(static function (): void {
            self::moveSignOutAddress();
        });
    }

    /**
     * Filament writes the member's sign-out route as `/logout`; the shop's address is `urls.customer_panel.sign_out` (`POST /cikis/`,
     * `POST /en/sign-out/`, MUS-05). The registered route keeps its name, method, middleware and CSRF protection and only its address
     * changes. Every panel writes it at the same `/logout`, so only the one registered last survives: each other panel's name goes to
     * its own route at the shop's address, which carries the same middleware and controller.
     */
    private static function moveSignOutAddress(): void
    {
        $paths = app(CustomerPanelPaths::class);
        $routes = Route::getRoutes();
        $routes->refreshNameLookups();

        foreach ($paths->locales() as $locale) {
            $prefix = 'filament.'.$paths->panelId($locale).'.auth.';
            $logout = $routes->getByName($prefix.'logout');

            if ($logout instanceof RegisteredRoute) {
                $logout->setUri($paths->address('sign_out', $locale));
                $logout->middleware('throttle:storefront-actions');

                continue;
            }

            $signOut = $routes->getByName($prefix.'sign-out');

            if ($signOut instanceof RegisteredRoute) {
                $named = clone $signOut;
                $named->action['as'] = $prefix.'logout';
                $routes->add($named);
            }
        }

        $routes->refreshNameLookups();
    }

    /**
     * CK-001, CK-004: the panel demands a verified address only while the setting says so, so the page and the panel never disagree.
     */
    private function emailVerificationRequired(): bool
    {
        return rescue(static fn (): bool => app(SecuritySettings::class)->email_verification_required, false, false);
    }

    public function panel(Panel $panel): Panel
    {
        return $this->localizedPanel($panel, app(CustomerPanelPaths::class)->defaultLocale());
    }

    private function localizedPanel(Panel $panel, string $locale): Panel
    {
        $paths = app(CustomerPanelPaths::class);
        $id = $paths->panelId($locale);

        return $panel
            ->id($id)
            // The language code is part of every address, not the panel's path: with a path Filament would register its own home
            // route there and shadow the shop's language home page ("/en/").
            ->path('')
            ->databaseTransactions()
            ->strictAuthorization()
            ->unsavedChangesAlerts()
            ->authGuard(AuthGuards::MEMBER)
            ->login(CustomerLogin::class)
            ->loginRouteSlug($paths->address('login', $locale))
            ->registration(CustomerRegister::class)
            ->registrationRouteSlug($paths->address('register', $locale))
            ->passwordReset(CustomerRequestPasswordReset::class, CustomerResetPassword::class)
            ->passwordResetRoutePrefix('')
            ->passwordResetRequestRouteSlug($paths->address('password_request', $locale))
            ->passwordResetRouteSlug($paths->address('password_reset', $locale))
            ->emailVerification(CustomerEmailVerification::class, isRequired: $this->emailVerificationRequired(...))
            ->emailVerificationRoutePrefix($paths->address('email_verification', $locale))
            ->emailVerificationPromptRouteSlug('')
            ->authenticatedRoutes(static function () use ($paths, $locale): void {
                // One fixed segment and one signed token (URL-70); the token is "{public id}-{address hash}".
                Route::get($paths->address('email_verification', $locale).'/{token}/', VerifyEmailLinkController::class)->where('token', VerifyEmailLinkController::TOKEN_PATTERN)->middleware(['signed', 'throttle:filament:auth'])->name('auth.email-verification.link');
                // The sign-out address of url-rules.md §4.2; Filament's own sign-out route is moved there too (moveSignOutAddress).
                Route::post($paths->address('sign_out', $locale).'/', LogoutController::class)->middleware('throttle:storefront-actions')->name('auth.sign-out');
            })
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: false)
            ->colors(static fn (): array => ['gray' => Color::Neutral, 'primary' => app(BrandColour::class)->palette()])
            ->brandName(static fn (): string => rescue(static fn (): string => app(GeneralSettings::class)->brand_name, config()->string('app.name'), false))
            ->brandLogo(static fn (): ?string => rescue(static fn (): ?string => app(StoreHead::class)->brandFileUrl(app(GeneralSettings::class)->logo), null, false))
            ->favicon(static fn (): string => rescue(static fn (): string => app(StoreHead::class)->faviconUrl(app(GeneralSettings::class)->favicon), StoreHead::EMPTY_ICON, false))
            ->homeUrl(static fn (): string => Account::getUrl(panel: $id))
            ->plugin(SharpThemePlugin::make())
            ->plugin(CompactThemePlugin::make())
            // The system's own font for every family: nothing is downloaded and no web font is preloaded (ADR-0739).
            ->font('system-ui', provider: LocalFontProvider::class)
            ->monoFont('system-ui', provider: LocalFontProvider::class)
            ->serifFont('system-ui', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/customer/theme.css')
            ->pages([Account::class, Orders::class, Returns::class, Invoices::class, ServiceRequests::class, Reviews::class, StockAlerts::class, Profile::class, Addresses::class, Appointments::class, PersonalData::class, Security::class, Windows::class])
            ->widgets([])
            ->topbar(false)
            // Order news (customer-panel.md §1); without a top bar the bell sits in the sidebar.
            ->databaseNotifications(livewireComponent: MemberNotifications::class)
            ->darkMode(false)
            ->sidebarWidth('17rem')
            ->navigationGroups(array_combine(array_column(CustomerNavigationGroup::cases(), 'name'), array_map(static fn (CustomerNavigationGroup $group): NavigationGroup => NavigationGroup::make()->label(static fn (): string => $group->getLabel()), CustomerNavigationGroup::cases())))
            ->userMenuItems([
                'logout' => static fn (Action $action): Action => $action->url(static fn (): string => $paths->signOut($locale))->postToUrl(),
                'store' => MenuItem::make()->label(static fn (): string => __('customer.account.back_to_store'))->url(static fn (): string => app(ContentUrl::class)->home())->icon(Heroicon::OutlinedArrowUturnLeft),
            ])
            // Sign-in, registration and account pages are never search results: the meta tag backs up the X-Robots-Tag header (the tag stays out of the other panels).
            ->renderHook(PanelsRenderHook::HEAD_START, static fn (): string => CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId()) ? '<meta name="robots" content="noindex, nofollow">' : '')
            ->renderHook(PanelsRenderHook::HEAD_END, static fn (): string => (string) app(Vite::class)('resources/js/panel-shell.js'))
            ->renderHook(PanelsRenderHook::HEAD_END, static fn (): string => CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId()) ? view('filament.customer.hooks.app-head')->render() : '')
            ->renderHook(PanelsRenderHook::CONTENT_END, static fn (): string => CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId()) ? view('filament.customer.hooks.install-entry')->render() : '', scopes: Account::class)
            ->renderHook(PanelsRenderHook::BODY_START, static fn (): string => view('filament.customer.hooks.store-header')->render())
            ->renderHook(PanelsRenderHook::BODY_END, static fn (): string => view('filament.customer.hooks.store-footer')->render())
            // Render hooks are global in Filament: the closure keeps this notice inside the customer panel (BLD-34).
            ->renderHook(PanelsRenderHook::CONTENT_START, static fn (): string => CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId()) && Auth::check() ? view('filament.customer.hooks.account-menu-button')->render() : '')
            ->renderHook(PanelsRenderHook::PAGE_START, static fn (): string => CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId()) && Auth::check() ? view('filament.customer.hooks.bounced-email')->render() : '')
            ->middleware([
                ApplySessionLifetime::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([AddNoIndexHeader::class], isPersistent: true)
            ->authMiddleware([Authenticate::class]);
    }
}
