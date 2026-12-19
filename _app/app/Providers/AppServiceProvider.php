<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\AdminLinks;
use App\Contracts\ContentDocumentKeeper;
use App\Contracts\CustomerInbox;
use App\Contracts\CustomerLinks;
use App\Contracts\CustomerPanelPageSlugs;
use App\Contracts\DiskUsageReader;
use App\Contracts\DnsTxtReader;
use App\Contracts\ExchangeRateProvider;
use App\Contracts\InstallmentProvider;
use App\Contracts\MerchantApiClient;
use App\Contracts\MerchantFeedDriver;
use App\Contracts\ResetLinkSender;
use App\Contracts\SocialFeedProvider;
use App\Contracts\StaffInbox;
use App\Filament\RichContent\EditorDocument;
use App\Filament\Support\FilamentAdminLinks;
use App\Filament\Support\FilamentCustomerInbox;
use App\Filament\Support\FilamentCustomerLinks;
use App\Filament\Support\FilamentCustomerPanelPageSlugs;
use App\Filament\Support\FilamentResetLinkSender;
use App\Filament\Support\FilamentStaffInbox;
use App\Filament\Support\LivewireCallGuard;
use App\Filament\Support\OutlineIcons;
use App\Http\Controllers\Auth\PanelLogoutController;
use App\Http\Middleware\SetLocaleFromUrl;
use App\Http\Responses\AdminAwareLogoutResponse;
use App\Listeners\HoldBackupLockDuringMigrations;
use App\Listeners\RecordUploadedImageDetails;
use App\Models\Category;
use App\Models\Locale;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\ServiceRequest;
use App\Notifications\Auth\BrandedResetPassword;
use App\Observers\ContentSlugObserver;
use App\Observers\IndexNowObserver;
use App\Observers\LocaleRoutesObserver;
use App\Observers\RelatedLinksObserver;
use App\Rules\AllowedUploadMime;
use App\Services\Audit\ConsoleCommandName;
use App\Services\Audit\SettingsAuditScope;
use App\Services\Cache\ReleaseCacheFlush;
use App\Services\Cache\ReleaseOptimizer;
use App\Services\Cart\CurrentCart;
use App\Services\Content\DraftContentDiscard;
use App\Services\Database\LazyLoadingPolicy;
use App\Services\Database\MariaDbCompatibleConnection;
use App\Services\Development\ServeEnvironment;
use App\Services\Errors\ErrorReference;
use App\Services\Identity\BreachedPasswords;
use App\Services\Identity\SignInContext;
use App\Services\Identity\StaffAwareSessionHandler;
use App\Services\Localization\LangAuditor;
use App\Services\Localization\LangKeyUsage;
use App\Services\Localization\Locales;
use App\Services\Localization\MissingTranslations;
use App\Services\Localization\OverriddenTexts;
use App\Services\Localization\OverridingTranslationLoader;
use App\Services\Localization\RegionalFormats;
use App\Services\Localization\TemplateLanguage;
use App\Services\Media\SanitizingFileAdder;
use App\Services\Merchant\Api\HttpMerchantApiClient;
use App\Services\Merchant\FileFeedDriver;
use App\Services\Messaging\Mail\OutgoingMailTracker;
use App\Services\Messaging\Mail\ShopMailManager;
use App\Services\Messaging\Templates\StaffTextBlock;
use App\Services\Operations\Health\DiskUsage;
use App\Services\Operations\Health\PhpDnsTxtReader;
use App\Services\Operations\Health\QuerySignals;
use App\Services\Operations\Scheduling\InProcessSchedule;
use App\Services\Operations\SlowQueryMonitor;
use App\Services\Panel\AdminTablePageSizes;
use App\Services\Payments\IyzicoInstallmentProvider;
use App\Services\Payments\Statements\BankStatementMatcher;
use App\Services\Pricing\MoneyRounding;
use App\Services\Reports\ReportMemo;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\OneClickUnsubscribeCsrf;
use App\Services\Routing\SlashedUrlGenerator;
use App\Services\Security\Crawlers\CrawlableRateLimit;
use App\Services\Security\ProductionGuard;
use App\Services\Security\RateLimits;
use App\Services\Seo\ShareImageResolver;
use App\Services\Social\InstagramGraphProvider;
use App\Services\Store\FlagArt;
use App\Services\Store\MarkupIndentation;
use App\Settings\MessagingSettings;
use App\Settings\RegionSettings;
use Carbon\CarbonImmutable;
use Filament\Auth\Http\Controllers\LogoutController as FilamentLogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Resources\Resource;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Js;
use Filament\Support\Enums\Alignment;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Table;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

use function Livewire\before;

use Livewire\Livewire;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;
use Spatie\MediaLibrary\MediaCollections\FileAdder;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The command line (cron) must find the same web folder the requests do.
        $publicDirectory = config('app.public_directory');

        if (is_string($publicDirectory) && $publicDirectory !== '') {
            $this->app->usePublicPath($publicDirectory);
            // The PDF library looks for a `public` folder of its own, which a single web folder (public_html) does not have: no PDF was drawn.
            config(['dompdf.public_path' => $publicDirectory]);
        }

        $this->runScheduleWithoutProcesses();

        $this->app->singleton(OverriddenTexts::class);
        // One read of each flag drawing per request, however many times a page prints it (spec 108).
        $this->app->singleton(FlagArt::class);
        // The shop's replaced storefront texts sit on top of the language files (ADR-0334).
        $this->app->extend('translation.loader', static fn (Loader $files): Loader => new OverridingTranslationLoader($files));

        // Same construction as Laravel's own `url` binding, with the generator that keeps the trailing slash of page addresses.
        $this->app->singleton('url', function (Application $app): SlashedUrlGenerator {
            $routes = $app['router']->getRoutes();
            $app->instance('routes', $routes);

            return new SlashedUrlGenerator($routes, $app->rebinding('request', static function (Application $app, Request $request): void {
                $app['url']->setRequest($request);
            }), $app['config']['app.asset_url']);
        });

        $this->app->bind(FilamentResetPassword::class, BrandedResetPassword::class);
        $this->app->bind(LogoutResponse::class, AdminAwareLogoutResponse::class);
        $this->app->bind(FilamentLogoutController::class, PanelLogoutController::class);
        // Every file that enters the media library goes through the metadata-stripping door (SEC-51).
        $this->app->bind(FileAdder::class, SanitizingFileAdder::class);
        // The panel supplies how staff are told things and where its screens live, so services stay independent of it.
        $this->app->bind(ContentDocumentKeeper::class, EditorDocument::class);
        $this->app->bind(StaffInbox::class, FilamentStaffInbox::class);
        $this->app->bind(AdminLinks::class, FilamentAdminLinks::class);
        $this->app->bind(CustomerInbox::class, FilamentCustomerInbox::class);
        $this->app->bind(CustomerLinks::class, FilamentCustomerLinks::class);
        $this->app->bind(ResetLinkSender::class, FilamentResetLinkSender::class);
        $this->app->bind(CustomerPanelPageSlugs::class, FilamentCustomerPanelPageSlugs::class);
        $this->app->bind(ExchangeRateProvider::class, static function (Application $app): ExchangeRateProvider {
            $code = $app->make(RegionSettings::class)->fx_provider;
            $class = config()->array('fx.providers')[$code] ?? null;

            if (! is_string($class) || ($code === 'fake' && $app->isProduction())) {
                throw new InvalidArgumentException('Unknown exchange rate source '.$code);
            }

            $driver = $app->make($class);
            assert($driver instanceof ExchangeRateProvider);

            return $driver;
        });

        // The breach lookup gives up quickly instead of holding a sign-up for the framework's thirty seconds. The framework's binding
        // is deferred, so it is extended rather than replaced.
        $this->app->extend(UncompromisedVerifier::class, static fn (UncompromisedVerifier $verifier, Application $app): UncompromisedVerifier => new NotPwnedVerifier($app->make(HttpFactory::class), config()->integer('security.password.breach_check_timeout_seconds')));
        $this->app->singleton(ErrorReference::class);
        $this->app->singleton(MissingTranslations::class);
        $this->app->singleton(OutgoingMailTracker::class);
        $this->app->singleton(StaffTextBlock::class);
        // MariaDB 10.6 (the live engine, ADR-0795) does not know the MySQL 8 collations the migrations name.
        Connection::resolverFor('mariadb', static fn ($pdo, string $database, string $prefix, array $config): MariaDbCompatibleConnection => new MariaDbCompatibleConnection($pdo, $database, $prefix, $config));
        $this->app->bind(DiskUsageReader::class, DiskUsage::class);
        $this->app->bind(DnsTxtReader::class, PhpDnsTxtReader::class);
        // The mail manager is deferred by the framework, so it is replaced by extending the binding.
        $this->app->extend('mail.manager', static fn (MailManager $manager, Application $app): ShopMailManager => new ShopMailManager($app));
        // A saved SMTP account takes effect at once, also in a running queue worker.
        Event::listen(SettingsSaved::class, static function (SettingsSaved $event): void {
            if ($event->settings instanceof MessagingSettings) {
                app('mail.manager')->purge('smtp');
            }
        });
        $this->app->singleton(SettingsAuditScope::class);
        $this->app->singleton(ConsoleCommandName::class);

        $this->app->scoped(ReportMemo::class);
        $this->app->scoped(ShareImageResolver::class);
        $this->app->scoped(DraftContentDiscard::class);
        $this->app->scoped(SignInContext::class);
        $this->app->bind(MoneyRounding::class, static fn (): MoneyRounding => MoneyRounding::fromConfig());

        $this->app->bind(MerchantFeedDriver::class, FileFeedDriver::class);
        // The instalment table of the card provider (ODM-22); iyzico answers only for a card BIN, so without one there is no table.
        $this->app->bind(InstallmentProvider::class, IyzicoInstallmentProvider::class);
        // Contracts never name their implementation; the choice is made here.
        $this->app->bind(MerchantApiClient::class, HttpMerchantApiClient::class);
        $this->app->bind(SocialFeedProvider::class, InstagramGraphProvider::class);
        // One read of the open transfers serves every row of the bank movement list.
        $this->app->scoped(BankStatementMatcher::class);

        $this->app->bind(TemplateLanguage::class, static fn (Application $app): TemplateLanguage => new TemplateLanguage($app->make('translator'), $app->make(MissingTranslations::class)));

        $this->app->bind(
            LangAuditor::class,
            static fn (Application $app): LangAuditor => new LangAuditor($app->make(Locales::class), $app->langPath(), usage: new LangKeyUsage([$app->path(), $app->resourcePath('views'), $app->basePath('routes'), $app->basePath('config')])),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ReleaseCacheFlush::run();
        ReleaseOptimizer::run();

        // The storefront pages stay inside their HTML budget (CRW-14): the templates are compiled without their indentation.
        $indentation = new MarkupIndentation(array_map(static fn (string $directory): string => resource_path('views/'.$directory), ['components/store', 'livewire/store', 'store', 'partials', 'errors']));
        Blade::precompiler(static fn (string $template): string => $indentation->strip($template, Blade::getPath()));

        // `php artisan serve` must keep a shell-provided database and URL (TD-001).
        ServeEnvironment::extend($this->app->isProduction());

        // The session table names the signed-in staff account on every request, whichever sign-in the page runs under (ADR-0747).
        Session::extend('database', static fn (Application $app): StaffAwareSessionHandler => new StaffAwareSessionHandler(
            $app->make('db')->connection($app->make('config')->get('session.connection')), $app->make('config')->string('session.table'), $app->make('config')->integer('session.lifetime'), $app,
        ));

        // Audit rows written without a model carry these short subject names; the alias lets the log screen resolve them (T5-v3-001).
        Relation::morphMap(['service_request' => ServiceRequest::class, 'return' => ReturnRequest::class]);

        // CODE-35: now() and every datetime cast yield CarbonImmutable, so a date can never be changed in place by a callee.
        Date::use(CarbonImmutable::class);

        // The cart count of the shell is read outside the Blade component (code-standards: no query inside a component).
        View::composer('components.store.layout', static function (ViewContract $view): void {
            $view->with('cartCount', app(CurrentCart::class)->count());
        });

        // A stylesheet or script is linked right after its preload, so the preload bought nothing and Safari reported it as unused ("preloaded but not used within a few seconds").
        Vite::usePreloadTagAttributes(static fn (string $src, string $url): false => false);

        // The one-click unsubscribe POST of a mail client carries no CSRF token (N-1).
        OneClickUnsubscribeCsrf::register();

        // Alpine behaviour of the project's own panel fields lives in resources/js and loads only where the field is drawn.
        FilamentAsset::register([AlpineComponent::make('signature-pad', resource_path('js/filament/signature-pad.js')), AlpineComponent::make('turnstile-field', resource_path('js/filament/turnstile-field.js'))]);
        // A sideways-scrolling panel table must be reachable with the keyboard (WCAG 2.1.1); the vendor markup has no hook for it.
        FilamentAsset::register([Js::make('scrollable-tables', resource_path('js/filament/scrollable-tables.js'))]);
        // The server writes the Turkish refusals; the browser's own balloon in another language must not pre-empt them.
        FilamentAsset::register([Js::make('panel-novalidate', resource_path('js/filament/panel-novalidate.js'))]);
        // Filament's own icons in the outline style the rest of the project uses.
        OutlineIcons::register();
        // The admin's sales bell rings in the browser with Web Audio (no sound file); the server only says when to ring.
        FilamentAsset::register([Js::make('sales-bell', resource_path('js/filament/sales-bell.js'))]);
        // The panel is Turkish only: the upload field's refusals are rewritten from the project's own sentences (TD-230, TD-236).
        FilamentAsset::register([Js::make('filepond-messages', resource_path('js/filament/filepond-messages.js'))]);
        FilamentAsset::registerScriptData(['filepond-messages' => __('media_admin.filepond', [], 'tr')]);

        // On a live or staging database migrate:fresh, refresh, reset, rollback and db:wipe refuse to run (MIG-11): old down() steps are for development only.
        DB::prohibitDestructiveCommands($this->app->environment('production', 'staging'));
        // M21 (monitoring.md section 3): a request that spends long in queries is logged and counted.
        $this->app->make(QuerySignals::class)->watchSlowRequests();
        // A relation read inside a loop is a hidden query per row (CODE-40).
        (new LazyLoadingPolicy)->register($this->app->isProduction());

        (new ProductionGuard)->assertSafe($this->app->isProduction(), config()->boolean('app.debug'), config()->boolean('security.mfa_required'), config()->boolean('session.secure'), config()->string('cache.stores.'.config()->string('cache.default').'.driver'), config()->boolean('activitylog.enabled'));
        FileUpload::configureUsing(static fn (FileUpload $upload): FileUpload => $upload->preventFilePathTampering()->rule(new AllowedUploadMime));
        // A browser may call a component method of this application only when it answers with no data (security-call-surface).
        before('call', $this->app->make(LivewireCallGuard::class));

        // Filament title-cases every label letter by letter, which breaks Turkish ('Üretim Işleri'); labels are written as intended.
        Resource::titleCaseModelLabel(false);
        // Filament lower-cases the first letter of a label inside a validation message, which would give 'ürün Adı'.
        Field::configureUsing(static fn (Field $field): Field => $field->validationAttribute(static function (Field $component): ?string {
            $label = $component->getLabel();

            return is_string($label) ? $label : null;
        }));
        // An empty repeater would otherwise show its one add button alone in the middle of the card; it sits at the start like every other button.
        Repeater::configureUsing(static fn (Repeater $repeater): Repeater => $repeater->addActionAlignment(Alignment::Start));
        // A card whose list is empty would otherwise be a blank box.
        // Its name is a machine key (`payment_rows`); without a label Filament would print that key as an English heading for screen readers.
        RepeatableEntry::configureUsing(static fn (RepeatableEntry $entry): RepeatableEntry => $entry->placeholder('—')->label(static fn (RepeatableEntry $component): string => (string) __(Lang::has('admin_common.lists.'.$component->getName()) ? 'admin_common.lists.'.$component->getName() : 'admin_common.lists.default')));
        Table::configureUsing(function (Table $table): Table {
            $sizes = $this->app->make(AdminTablePageSizes::class);
            $member = static fn (): bool => CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId());

            // A member's lists read as cards on a phone; a wide table hid its actions off the screen (spec 071).
            return $table->defaultPaginationPageOption(static fn (): int => $sizes->default($member()))
                ->paginationPageOptions(static fn (): array => $sizes->options($member()))
                ->stackedOnMobile($member);
        });
        $this->app->make(RegionalFormats::class)->register();
        Locale::observe(LocaleRoutesObserver::class);
        Product::observe(IndexNowObserver::class);
        Category::observe(IndexNowObserver::class);
        Page::observe(IndexNowObserver::class);
        Post::observe(IndexNowObserver::class);
        Page::observe(ContentSlugObserver::class);
        Product::observe(RelatedLinksObserver::class);
        Category::observe(RelatedLinksObserver::class);
        Page::observe(RelatedLinksObserver::class);
        Post::observe(RelatedLinksObserver::class);
        Post::observe(ContentSlugObserver::class);
        $this->app->make(RateLimits::class)->register();
        // MUS-64: the password rules of every form live here once (security.md §5).
        Password::defaults(static fn (): Password => BreachedPasswords::guard(Password::min(config()->integer('security.password.min_length'))->letters()->numbers()));
        (new SlowQueryMonitor)->register();
        (new CrawlableRateLimit)->register();
        Livewire::addPersistentMiddleware([SetLocaleFromUrl::class]);
        Lang::handleMissingKeysUsing(function (string $key, array $replace, ?string $locale): string {
            $this->app->make(MissingTranslations::class)->record($key, $locale);

            return $key;
        });
        $this->app->booted(static function (): void {
            self::throttleLivewireUpdates();
        });
        Event::listen(MediaHasBeenAddedEvent::class, RecordUploadedImageDetails::class);
        Http::globalOptions(['connect_timeout' => config()->integer('outbound_http.connect_timeout_seconds')]);
        Event::listen(CommandStarting::class, static fn (CommandStarting $event) => app(ConsoleCommandName::class)->started($event->command));
        Event::listen(CommandFinished::class, static fn () => app(ConsoleCommandName::class)->finished());
        // BCK-06: backups and migrations never overlap.
        $this->app->singleton(HoldBackupLockDuringMigrations::class);
        Event::listen(MigrationsStarted::class, [HoldBackupLockDuringMigrations::class, 'started']);
        Event::listen(MigrationsEnded::class, [HoldBackupLockDuringMigrations::class, 'ended']);
    }

    /**
     * The shared Livewire update endpoint has its own ceiling (P7-011). The route Livewire registered keeps its name and hashed
     * path; only the limiter is added to it.
     */
    private static function throttleLivewireUpdates(): void
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_ends_with((string) $route->getName(), 'livewire.update')) {
                $route->middleware('throttle:livewire-update');
            }
        }
    }

    /**
     * A shared hosting may forbid PHP to start processes or to listen for signals; the scheduled work then runs in the cron process itself (ADR-0859).
     */
    private function runScheduleWithoutProcesses(): void
    {
        if (extension_loaded('pcntl') && ! function_exists('pcntl_async_signals')) {
            require_once app_path('Services/Operations/Scheduling/missing_signal_functions.php');
        }

        if (InProcessSchedule::isNeeded()) {
            $this->app->singleton(Schedule::class, static fn (): Schedule => new InProcessSchedule(config()->string('app.timezone')));
        }
    }
}
