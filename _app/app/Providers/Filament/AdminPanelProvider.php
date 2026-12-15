<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Auth\AdminLogin;
use App\Filament\Auth\StaffRequestPasswordReset;
use App\Filament\Auth\StaffResetPassword;
use App\Filament\Navigation\AdminNavigation;
use App\Filament\Navigation\AdminSidebarBlocks;
use App\Filament\Navigation\MenuSearchProvider;
use App\Filament\Pages\Auth\StaffProfile;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Settings\ContactSettingsPage;
use App\Filament\PanelIds;
use App\Filament\Resources\ActivityLogs\AuditLogResource;
use App\Filament\Support\AdminMultiFactor;
use App\Http\Controllers\Admin\BankTransferReceiptController;
use App\Http\Controllers\Admin\BannerPreviewController;
use App\Http\Controllers\Admin\ContentPreviewController;
use App\Http\Controllers\Admin\ReturnPhotoController;
use App\Http\Controllers\Admin\ServicePhotoController;
use App\Http\Controllers\Admin\VisitPhotoController;
use App\Http\Controllers\Documents\DocumentPreviewController;
use App\Http\Middleware\AddNoIndexHeader;
use App\Http\Middleware\ApplySessionLifetime;
use App\Http\Middleware\RequireMfaForConfiguredRoles;
use App\Livewire\Panels\StaffNotifications;
use App\Services\Appearance\BrandColour;
use App\Services\Identity\AuthGuards;
use App\Services\Routing\AdminPath;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\StoreHead;
use App\Settings\GeneralSettings;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\CompactTheme\CompactThemePlugin;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationBuilder;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\SharpTheme\SharpThemePlugin;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Rmsramos\Activitylog\ActivitylogPlugin;

/**
 * Admin panel skeleton (docs/06-panels/blueprints/admin-dashboard.md). Resources, roles and MFA arrive in later phases.
 */
final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel
            ->default()
            ->id(PanelIds::ADMIN)
            ->path(app(AdminPath::class)->current())
            ->databaseTransactions()
            ->strictAuthorization()
            ->authGuard(AuthGuards::STAFF)
            ->login(AdminLogin::class)
            // Choosing a new password signs nobody in, so the second factor still guards the next sign-in (ADR 0320).
            ->passwordReset(StaffRequestPasswordReset::class, StaffResetPassword::class)
            // Inside the panel layout, not the bare sign-in card: only there are the page's own buttons and the menu drawn (DK-03).
            ->profile(StaffProfile::class, isSimple: false)
            // A new address counts only after it is confirmed, and the old one is told with a way to stop it (DK-01).
            ->emailChangeVerification()
            ->databaseNotifications(livewireComponent: StaffNotifications::class)
            // Full width and a sidebar that narrows to icons; the top bar carries the system-wide search, notifications and the user menu.
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16rem')
            // The whole screen on every page, the Filament option the Compact theme names for wide tables (ADR-0332).
            ->maxContentWidth(Width::Full)
            ->colors(static fn (): array => [
                'gray' => Color::Neutral,
                'primary' => app(BrandColour::class)->palette(),
            ])
            ->brandName(static fn (): string => rescue(
                static fn (): string => app(GeneralSettings::class)->brand_name,
                config()->string('app.name'),
                false,
            ))
            ->brandLogo(static fn (): ?string => rescue(static fn (): ?string => app(StoreHead::class)->brandFileUrl(app(GeneralSettings::class)->logo), null, false))
            ->favicon(static fn (): string => rescue(static fn (): string => app(StoreHead::class)->faviconUrl(app(GeneralSettings::class)->favicon), StoreHead::EMPTY_ICON, false))
            ->plugin(SharpThemePlugin::make())
            ->plugin(CompactThemePlugin::make())
            // Resources are discovered before the plugins so Shield sees the project's published RoleResource and skips its own copy.
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->plugin(FilamentShieldPlugin::make())
            ->plugin(ActivitylogPlugin::make()->resource(AuditLogResource::class)->datetimeFormat(static fn (): string => config()->string('regional.date_time_format'))->isRestoreActionHidden(true)->isRestoreModelActionHidden(true))
            ->multiFactorAuthentication(AdminMultiFactor::providers(), isRequired: AdminMultiFactor::isRequired())
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireMfaForConfiguredRoles::class)
            // The system's own font for every family: nothing is downloaded and no web font is preloaded (ADR-0739).
            ->font('system-ui', provider: LocalFontProvider::class)
            ->monoFont('system-ui', provider: LocalFontProvider::class)
            ->serifFont('system-ui', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/admin/theme.css')
            // Two menus built from AdminMenuMap: the main one, and on a settings screen the settings menu in its place.
            ->navigation(static fn (NavigationBuilder $builder): NavigationBuilder => app(AdminNavigation::class)->build($builder))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, static fn (): string => AdminSidebarBlocks::header())
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, static fn (): string => AdminSidebarBlocks::pinned())
            ->globalSearch(MenuSearchProvider::class)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->globalSearchFieldKeyBindingSuffix()
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            // Panel render hooks are global in Filament, so the closure itself keeps this admin-only warning out of the customer panel (F-04).
            ->renderHook(PanelsRenderHook::PAGE_START, static fn (): string => Auth::check() && Filament::getCurrentPanel()?->getId() === 'admin' ? view('filament.hooks.undecryptable-settings-warning')->render().view('filament.hooks.commercial-info-warning')->render() : '')
            ->renderHook(PanelsRenderHook::PAGE_START, static fn (): string => Auth::check() && Filament::getCurrentPanel()?->getId() === 'admin' ? view('filament.hooks.integration-warnings')->render() : '')
            ->renderHook(PanelsRenderHook::PAGE_START, static fn (): string => Auth::check() && Filament::getCurrentPanel()?->getId() === 'admin' ? view('filament.hooks.business-profile-reminder')->render() : '', scopes: [Dashboard::class, ContactSettingsPage::class])
            ->renderHook(PanelsRenderHook::PAGE_START, static fn (): string => Auth::check() && Filament::getCurrentPanel()?->getId() === 'admin' ? view('filament.hooks.maintenance-warning')->render() : '')
            // The developer credit of the shop (VIS-03), from the settings; admin only, like the warning above.
            // The sales bell (new orders, reported bank transfers) sits beside the notifications in the top bar of every admin page.
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, static fn (): string => Auth::check() && Filament::getCurrentPanel()?->getId() === 'admin' ? Blade::render('<livewire:panels.sales-bell />') : '')
            ->renderHook(PanelsRenderHook::FOOTER, static fn (): string => Filament::getCurrentPanel()?->getId() === 'admin' ? view('filament.hooks.developer-credit')->render() : '')
            ->unsavedChangesAlerts()
            // Sidebar links swap the page without a full reload, and a link is prepared while the pointer is over it (ADR-0785).
            ->spa(hasPrefetching: true)
            // Outside the signed-in group on purpose: a visitor without a session gets a 404 here, not a sign-in page.
            ->routes(static function (): void {
                Route::get('content-preview/{type}/{publicId}/{locale}/', ContentPreviewController::class)->where(['type' => 'page|post|home', 'publicId' => '[0-9A-Za-z]{26}', 'locale' => '[a-z]{2}'])->name('content.preview');
            })
            ->authenticatedRoutes(static function (Panel $panel): void {
                // A plain route gets no second-factor check from Filament, which adds it to its pages only: the same rule is added here.
                Route::get('document-preview/{publicId}/', DocumentPreviewController::class)->where('publicId', '[0-9A-Za-z]{26}')->name('documents.preview')
                    ->middleware($panel->isMultiFactorAuthenticationRequired() ? [$panel->getMultiFactorAuthenticationRequiredMiddlewareName()] : []);
                Route::get('visit-photo/{publicId}/', VisitPhotoController::class)->where('publicId', '[0-9A-Za-z]{26}')->name('visits.photo')
                    ->middleware($panel->isMultiFactorAuthenticationRequired() ? [$panel->getMultiFactorAuthenticationRequiredMiddlewareName()] : []);
                Route::get('service-photo/{publicId}/', ServicePhotoController::class)->where('publicId', '[0-9A-Za-z]{26}')->name('service.photo')
                    ->middleware($panel->isMultiFactorAuthenticationRequired() ? [$panel->getMultiFactorAuthenticationRequiredMiddlewareName()] : []);
                Route::get('banner-preview/{publicId}/{locale}/', BannerPreviewController::class)->where(['publicId' => '[0-9A-Za-z]{26}', 'locale' => '[a-z]{2}'])->name('banners.preview')
                    ->middleware($panel->isMultiFactorAuthenticationRequired() ? [$panel->getMultiFactorAuthenticationRequiredMiddlewareName()] : []);
                Route::get('bank-transfer-receipt/{publicId}/', BankTransferReceiptController::class)->where('publicId', '[0-9A-Za-z]{26}')->name('bank-transfers.receipt')
                    ->middleware($panel->isMultiFactorAuthenticationRequired() ? [$panel->getMultiFactorAuthenticationRequiredMiddlewareName()] : []);
                Route::get('return-photo/{publicId}/', ReturnPhotoController::class)->where('publicId', '[0-9A-Za-z]{26}')->name('returns.photo')
                    ->middleware($panel->isMultiFactorAuthenticationRequired() ? [$panel->getMultiFactorAuthenticationRequiredMiddlewareName()] : []);
            })
            ->userMenuItems([
                'store' => MenuItem::make()->label(static fn (): string => __('customer.account.back_to_store'))->url(static fn (): string => app(ContentUrl::class)->home())->icon(Heroicon::OutlinedArrowUturnLeft),
            ])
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
            ->authMiddleware([
                Authenticate::class,
            ]);

        return $panel;
    }
}
