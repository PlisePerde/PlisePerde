<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\AppShell\AppleAppSiteAssociationController;
use App\Http\Controllers\Messaging\EmailWebhookController;
use App\Http\Controllers\Messaging\SmsWebhookController;
use App\Http\Controllers\Messaging\WhatsAppWebhookController;
use App\Http\Controllers\Payments\PaymentWebhookController;
use App\Http\Controllers\Security\CspReportController;
use App\Http\Controllers\Security\HealthReportController;
use App\Http\Controllers\Security\SecurityTxtController;
use App\Http\Controllers\Seo\AdsTxtController;
use App\Http\Controllers\Seo\AiTxtController;
use App\Http\Controllers\Seo\ArdManifestController;
use App\Http\Controllers\Seo\BlogFeedController;
use App\Http\Controllers\Seo\FaviconController;
use App\Http\Controllers\Seo\HumansTxtController;
use App\Http\Controllers\Seo\IndexNowKeyController;
use App\Http\Controllers\Seo\LlmsFullTxtController;
use App\Http\Controllers\Seo\LlmsTxtController;
use App\Http\Controllers\Seo\MarkdownMirrorController;
use App\Http\Controllers\Seo\MerchantFeedController;
use App\Http\Controllers\Seo\RobotsController;
use App\Http\Controllers\Seo\SitemapController;
use App\Http\Controllers\Seo\TdmRepController;
use App\Http\Controllers\Shipping\ShippingWebhookController;
use App\Http\Controllers\Store\AppDeviceController;
use App\Http\Controllers\Store\BannerClickController;
use App\Http\Controllers\Store\BlogAuthorController;
use App\Http\Controllers\Store\BlogCategoryController;
use App\Http\Controllers\Store\BlogController;
use App\Http\Controllers\Store\BrandController;
use App\Http\Controllers\Store\CardPaymentController;
use App\Http\Controllers\Store\CatalogPdfController;
use App\Http\Controllers\Store\ContactController;
use App\Http\Controllers\Store\FabricSampleController;
use App\Http\Controllers\Store\FavoritesController;
use App\Http\Controllers\Store\FormPageController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\HtmlSitemapController;
use App\Http\Controllers\Store\LegacyReviewPhotoController;
use App\Http\Controllers\Store\LegalPageController;
use App\Http\Controllers\Store\LegalRedirectController;
use App\Http\Controllers\Store\MovedMediaFileController;
use App\Http\Controllers\Store\NewsletterConfirmController;
use App\Http\Controllers\Store\NewsletterSignupController;
use App\Http\Controllers\Store\OrderThanksController;
use App\Http\Controllers\Store\PersonalDataDownloadController;
use App\Http\Controllers\Store\PrivacyRequestVerifyController;
use App\Http\Controllers\Store\PwaController;
use App\Http\Controllers\Store\RecoverCartController;
use App\Http\Controllers\Store\RegionController;
use App\Http\Controllers\Store\RenamedMediaFileController;
use App\Http\Controllers\Store\ResolveContentController;
use App\Http\Controllers\Store\ReviewFormController;
use App\Http\Controllers\Store\ReviewPhotoController;
use App\Http\Controllers\Store\SearchController;
use App\Http\Controllers\Store\SplashScreenController;
use App\Http\Controllers\Store\StockAlertController;
use App\Http\Controllers\Store\StoreReviewsController;
use App\Http\Controllers\Store\StyleguideController;
use App\Http\Controllers\Store\ThemeStylesheetController;
use App\Http\Controllers\Store\UnsubscribeController;
use App\Http\Controllers\Store\WebVitalsController;
use App\Http\Controllers\Workshop\JobLinkController;
use App\Http\Middleware\ApplySessionLifetime;
use App\Http\Middleware\PublicApi;
use App\Http\Middleware\ServeGuestPageCache;
use App\Services\Media\ReadableFolders;
use App\Services\Newsletter\NewsletterConfirmUrl;
use App\Services\Privacy\PersonalDataDownloadUrl;
use App\Services\Production\WorkshopJobLink;
use App\Services\Routing\TokenPageUrl;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', HomeController::class)->name('home');
// The local design workbench (routes/local.php) is not packaged and never loads outside a local machine.
if (app()->isLocal() && is_file(__DIR__.'/local.php')) {
    require __DIR__.'/local.php';
}

// Detailed health report for an outside watcher (monitoring.md section 2): no session, no cookie, token only.
Route::get('/health.json', HealthReportController::class)->withoutMiddleware('web')->middleware('throttle:api')->name('ops.health-report');

Route::get('/robots.txt', RobotsController::class)->middleware('conditional')->withoutMiddleware('web')->name('robots');
Route::get('/ai.txt', AiTxtController::class)->middleware('conditional')->withoutMiddleware('web')->name('ai.txt');
Route::get('/favicon.ico', FaviconController::class)->withoutMiddleware('web')->name('favicon');
Route::get('/humans.txt', HumansTxtController::class)->middleware('conditional')->withoutMiddleware('web')->name('humans.txt');
Route::get('/ads.txt', AdsTxtController::class)->middleware('conditional')->withoutMiddleware('web')->name('ads.txt');
Route::get('/feed/google-products-{key}.tsv', MerchantFeedController::class)->where('key', '[a-z]{2}')->middleware(['throttle:crawlable', 'conditional'])->withoutMiddleware('web')->name('merchant.feed');
// Per-language llms files (ADR-0788, AI-12): the default language at the root, every other language under its code.
foreach ([config()->string('store_pages.default_locale'), ...config()->array('store_pages.prefixed_locales')] as $llmsLocale) {
    $llmsPrefix = $llmsLocale === config()->string('store_pages.default_locale') ? '' : '/'.$llmsLocale;
    $llmsSuffix = $llmsLocale === config()->string('store_pages.default_locale') ? '' : '.'.$llmsLocale;
    Route::get($llmsPrefix.'/llms.txt', LlmsTxtController::class)->defaults('locale', $llmsLocale)->middleware('conditional')->withoutMiddleware('web')->name('llms'.$llmsSuffix);
    Route::get($llmsPrefix.'/llms-full.txt', LlmsFullTxtController::class)->defaults('locale', $llmsLocale)->middleware('conditional')->withoutMiddleware('web')->name('llms.full'.$llmsSuffix);
}
Route::get('/{key}.txt', IndexNowKeyController::class)->where('key', '[A-Za-z0-9]{8,128}')->name('indexnow.key');
// The public read-only catalogue API (spec 060): anonymous, no session, rate limited, ETag; 404 while switched off.
foreach ([
    'api.products' => ['/api/v1/products', 'products'],
    'api.product' => ['/api/v1/products/{publicId}', 'product'],
    'api.categories' => ['/api/v1/categories', 'categories'],
    'api.openapi' => ['/api/v1/openapi.json', 'openApi'],
    'api.catalog' => ['/.well-known/api-catalog', 'apiCatalog'],
] as $name => [$uri, $action]) {
    Route::get($uri, [CatalogController::class, $action])
        ->middleware([PublicApi::class, 'throttle:public-api', 'conditional'])
        ->withoutMiddleware('web')
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name($name);
}
// Per-language sitemap trees (ADR-0780): the default language at the root, every other language under its code. A type with more than
// `seo.sitemap.max_urls` rows continues in numbered files (the first file keeps the plain name).
$sitemapLocales = ['' => config()->string('store_pages.default_locale')];

foreach (config()->array('store_pages.prefixed_locales') as $prefixedLocale) {
    $sitemapLocales['/'.$prefixedLocale] = $prefixedLocale;
}

foreach ($sitemapLocales as $prefix => $locale) {
    $suffix = $locale === config()->string('store_pages.default_locale') ? '' : '.'.$locale;
    Route::get($prefix.'/sitemap.xml', [SitemapController::class, 'index'])->defaults('locale', $locale)->middleware('conditional')->withoutMiddleware('web')->name('sitemap'.$suffix);
    Route::get($prefix.config()->string('urls.blog_feed_path'), BlogFeedController::class)->defaults('locale', $locale)->middleware('conditional')->withoutMiddleware('web')->name('blog.feed'.$suffix);
    Route::get($prefix.'/sitemap.xsl', [SitemapController::class, 'stylesheet'])->defaults('locale', $locale)->withoutMiddleware('web')->name('sitemap.stylesheet'.$suffix);
    Route::get($prefix.'/sitemap-{type}.xml', [SitemapController::class, 'show'])->defaults('locale', $locale)->where('type', '[a-z-]+')->middleware('conditional')->withoutMiddleware('web')->name('sitemap.show'.$suffix);
    Route::get($prefix.'/sitemap-{type}-{page}.xml', [SitemapController::class, 'show'])->defaults('locale', $locale)->where(['type' => '[a-z-]+', 'page' => '[2-9]|[1-9][0-9]+'])->middleware('conditional')->withoutMiddleware('web')->name('sitemap.page'.$suffix);
}

// Technical files carry no visitor state, so they start no session and set no cookie: a shared cache may then keep them (GUVENLIK-01).
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->withoutMiddleware('web')->name('pwa.manifest');
Route::get('/{locale}/manifest.webmanifest', [PwaController::class, 'manifest'])->withoutMiddleware('web')->where('locale', '[a-z]{2}')->name('pwa.manifest.locale');
Route::get('/theme.css', ThemeStylesheetController::class)->withoutMiddleware('web')->name('theme.stylesheet');
Route::get('/splash-{width}x{height}.png', SplashScreenController::class)->withoutMiddleware('web')->where(['width' => '[0-9]{1,4}', 'height' => '[0-9]{1,4}'])->name('pwa.splash');
Route::get('/sw.js', [PwaController::class, 'worker'])->withoutMiddleware('web')->name('pwa.worker');
// The offline page is a standalone shell: it must open while the session and cache stores are down, so it starts no session (ERR-03).
$offlineMiddleware = [StartSession::class, ShareErrorsFromSession::class, ApplySessionLifetime::class, ServeGuestPageCache::class, PreventRequestForgery::class];
Route::get(config()->string('pwa.offline_path'), [PwaController::class, 'offline'])->withoutMiddleware($offlineMiddleware)->name('pwa.offline');
Route::get('/{locale}'.config()->string('pwa.offline_path'), [PwaController::class, 'offline'])->withoutMiddleware($offlineMiddleware)->where('locale', '[a-z]{2}')->name('pwa.offline.locale');

Route::get('/_styleguide/', StyleguideController::class)->name('store.styleguide');
Route::get('/_styleguide/tokens.json', [StyleguideController::class, 'tokens'])->name('store.styleguide.tokens');
Route::get('/_styleguide/errors/{code}/', [StyleguideController::class, 'error'])->whereNumber('code')->name('store.styleguide.error');
Route::get('/_styleguide/mail/{key}/', [StyleguideController::class, 'mail'])->name('store.styleguide.mail');
Route::get('/_styleguide/livewire/{name}/', [StyleguideController::class, 'livewire'])->name('store.styleguide.livewire');
Route::get('/_styleguide/pdf/{key}/', [StyleguideController::class, 'pdf'])->name('store.styleguide.pdf');

Route::get('/.well-known/security.txt', SecurityTxtController::class)->name('security.txt');
Route::get('/.well-known/apple-app-site-association', AppleAppSiteAssociationController::class)->name('apple-app-site-association');
Route::get('/.well-known/tdmrep.json', TdmRepController::class)->middleware('conditional')->name('tdmrep');
// Agentic Resource Discovery (AI-35): one manifest under both names ARD consumers read; technical files start no session.
Route::get('/.well-known/ard.json', ArdManifestController::class)->middleware('conditional')->withoutMiddleware('web')->name('ard.manifest');
Route::get('/.well-known/ai-catalog.json', ArdManifestController::class)->middleware('conditional')->withoutMiddleware('web')->name('ai-catalog.manifest');
Route::post('/csp-report', CspReportController::class)->middleware('throttle:csp-report')->name('csp.report');
// Real-user Core Web Vitals beacon (T-4.8.03); a technical endpoint, so no trailing slash.
Route::post('/api/rum', WebVitalsController::class)->middleware('throttle:api')->name('rum.store');
// Banner button press counter: consent-gated day count, no visitor data; a technical endpoint, so no trailing slash.
Route::post('/api/banner-click', BannerClickController::class)->middleware('throttle:api')->name('banner-click.store');

Route::post('/webhooks/payments/{provider}', PaymentWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.payments');
Route::post('/webhooks/shipping/{carrier}', ShippingWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.shipping');
Route::post('/webhooks/sms/{provider}', SmsWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.sms');
Route::post('/webhooks/email', EmailWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.email');
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:webhooks')->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:webhooks')->name('webhooks.whatsapp');

Route::post('/samples/add', FabricSampleController::class)->middleware('throttle:storefront-actions')->name('samples.add');
Route::post('/app/device', [AppDeviceController::class, 'store'])->middleware('throttle:storefront-actions')->name('app-device.store');
Route::post('/region', RegionController::class)->middleware('throttle:storefront-actions')->name('region.select');
Route::post('/newsletter', NewsletterSignupController::class)->middleware('throttle:storefront-actions')->name('newsletter.subscribe');
Route::post('/favorites/toggle', [FavoritesController::class, 'toggle'])->middleware('throttle:storefront-actions')->name('favorites.toggle');
Route::post('/favorites/sync', [FavoritesController::class, 'sync'])->middleware('throttle:storefront-actions')->name('favorites.sync');
Route::post('/favorites/list', [FavoritesController::class, 'list'])->middleware('throttle:storefront-actions')->name('favorites.list');
$pageControllers = [
    'search' => SearchController::class,
    'blog' => BlogController::class,
    'blog.author' => BlogAuthorController::class,
    'order.thanks' => OrderThanksController::class,
    'review.form' => ReviewFormController::class,
    'card.payment' => CardPaymentController::class,
    'contact' => ContactController::class,
    'site-map' => HtmlSitemapController::class,
    'store-reviews' => StoreReviewsController::class,
];

$defaultLocale = config()->string('store_pages.default_locale');

foreach (config('store_pages.pages') as $key => $page) {
    foreach ($page['slugs'] as $locale => $slug) {
        $path = ($locale === $defaultLocale ? '/' : '/'.$locale.'/').$slug.'/'.(isset($page['suffix']) ? $page['suffix'].'/' : '');
        $route = match (true) {
            isset($page['view']) => Route::view($path, $page['view']),
            isset($page['form']) => Route::get($path, FormPageController::class)->defaults('formPage', $key),
            default => Route::get($path, $pageControllers[$page['controller']]),
        };
        $route->name($locale === $defaultLocale ? $key : $key.'.'.$locale);

        if (in_array($key, ['order.thanks', 'card.payment'], true)) {
            $route->middleware('private.order');
        }

        if ($key === 'search') {
            // The results page shares the search budget of the live suggestions (ARA-56).
            $route->middleware('throttle:search');
        }

        if (isset($page['suffix'])) {
            // An author page also reads with its address word (ADR-0830); every other page with an id takes the public id only.
            $route->where('publicId', $key === 'blog.author' ? '[0-9A-Za-z]{26}|[a-z0-9]+(?:-[a-z0-9]+)*' : '[0-9A-Za-z]{26}');
        }
    }
}

// Language home pages: "/en/", "/de/", ... (the Turkish home is "/").
Route::get('/{locale}/', HomeController::class)->whereIn('locale', config('store_pages.prefixed_locales'))->name('home.locale');
foreach (array_keys(config('newsletter.confirm_slugs')) as $locale) {
    $isDefault = $locale === config('store_pages.default_locale');
    $path = NewsletterConfirmUrl::path((string) $locale, '{token}');
    Route::get($path, [NewsletterConfirmController::class, 'show'])->where('token', '[A-Za-z0-9_-]+')->middleware('private.order')->name('newsletter.confirm.show'.($isDefault ? '' : '.'.$locale));
    Route::post($path, [NewsletterConfirmController::class, 'confirm'])->where('token', '[A-Za-z0-9_-]+')->middleware(['throttle:token-submit', 'private.order'])->name('newsletter.confirm'.($isDefault ? '' : '.'.$locale));
}
$tokenPages = [
    'stock_confirm' => ['show' => [StockAlertController::class, 'showConfirm'], 'submit' => [StockAlertController::class, 'confirm']],
    'stock_cancel' => ['show' => [StockAlertController::class, 'showCancel'], 'submit' => [StockAlertController::class, 'cancel']],
    'cart_recover' => ['show' => RecoverCartController::class, 'show_throttle' => 'token-page-view'],
    'privacy_verify' => ['show_throttle' => 'token-submit', 'show' => [PrivacyRequestVerifyController::class, 'show'], 'submit' => [PrivacyRequestVerifyController::class, 'confirm']],
    'unsubscribe' => ['show' => [UnsubscribeController::class, 'show'], 'submit' => [UnsubscribeController::class, 'withdraw']],
];

foreach (config('token_pages') as $key => $page) {
    foreach (array_keys($page['slugs']) as $locale) {
        $path = TokenPageUrl::path($key, (string) $locale, $page['token'] ? '{token}' : null);
        $show = Route::get($path, $tokenPages[$key]['show'])->middleware('private.order')->name('token.'.$key.'.'.$locale);

        if (isset($tokenPages[$key]['show_throttle'])) {
            $show->middleware('throttle:'.$tokenPages[$key]['show_throttle']);
        }

        if ($page['token']) {
            $show->where('token', $key === 'privacy_verify' ? '[A-Za-z0-9_-]+' : '[a-f0-9]{40,64}');
        }

        if (isset($tokenPages[$key]['submit'])) {
            Route::post($path, $tokenPages[$key]['submit'])->where($page['token'] ? ['token' => '[A-Za-z0-9_-]+'] : [])->middleware(['throttle:token-submit', 'private.order'])->name('token.'.$key.'.'.$locale.'.submit');
        }
    }
}
// A member's own export file: one slug per language and a single token "{file stamp}-{format}" (URL-70).
foreach (config('privacy.download_slugs') as $locale => $slug) {
    Route::get(PersonalDataDownloadUrl::path($locale, '{token}'), PersonalDataDownloadController::class)->where('token', PersonalDataDownloadUrl::TOKEN_PATTERN)->middleware(['auth', 'throttle:download'])->name('privacy.download.'.$locale);
}
foreach (config('legal.pages') as $code => $slugs) {
    foreach ($slugs as $locale => $slug) {
        Route::get($locale === config('store_pages.default_locale') ? '/'.$slug.'/' : '/'.$locale.'/'.$slug.'/', LegalPageController::class)->defaults('code', $code)->name('legal.'.$code.'.'.$locale);
    }
}
foreach (config('legal.former_slugs') as $locale => $formerSlugs) {
    foreach ($formerSlugs as $former => $code) {
        Route::get('/'.$locale.'/'.$former.'/', LegalRedirectController::class)->defaults('code', $code)->name('legal-former.'.$locale.'.'.$former);
    }
}
// The QR code of a workshop sheet (AS-05, ADR 0321): takes a signed-in staff member to the job, everybody else gets a 404.
Route::get('/'.config()->string('urls.workshop_job_segment').'/{publicId}/', JobLinkController::class)->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')->middleware(['private.order', 'throttle:token-page-view'])->name(WorkshopJobLink::ROUTE);
// A brand page is the one content address one level below the root: the language's brand segment and the slug (ADR-0777).
foreach (config()->array('urls.brand_segments') as $brandLocale => $brandSegment) {
    Route::get(($brandLocale === config()->string('store_pages.default_locale') ? '/' : '/'.$brandLocale.'/').$brandSegment.'/{slug}/', BrandController::class)
        ->where('slug', '[a-z0-9]+(-[a-z0-9]+)*')->name($brandLocale === config()->string('store_pages.default_locale') ? 'brand' : 'brand.'.$brandLocale);
}

// A blog category page is the other content address one level below the root: the language's category segment and the slug (ADR-0803).
foreach (config()->array('urls.blog_category_segments') as $categoryLocale => $categorySegment) {
    Route::get(($categoryLocale === config()->string('store_pages.default_locale') ? '/' : '/'.$categoryLocale.'/').$categorySegment.'/{slug}/', BlogCategoryController::class)
        ->where('slug', '[a-z0-9]+(-[a-z0-9]+)*')->name($categoryLocale === config()->string('store_pages.default_locale') ? 'blog.category' : 'blog.category.'.$categoryLocale);
}

Route::get('/media/reviews/{fileName}', ReviewPhotoController::class)->where('fileName', '[a-z0-9][a-z0-9-]*\.webp')->middleware('throttle:review-photo')->name('review.photo');
Route::get('/review-photos/{publicId}', LegacyReviewPhotoController::class)->where('publicId', '[0-9A-Za-z]{26}')->name('review.photo.legacy');

// A file that sat in a uuid folder before ADR-0812 keeps that address through a 301 (ICR-37); existing files are served by the web server before this.
Route::get('/media/{uuid}/{path}', MovedMediaFileController::class)->where(['uuid' => '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}', 'path' => '(conversions/)?[a-z0-9\-]+\.[a-z0-9]+'])->middleware('throttle:moved-media')->name('media.moved');
// A renamed file keeps its old address inside its readable folder through a 301 (ICR-45).
Route::get('/media/{folder}/{path}', RenamedMediaFileController::class)->where(['folder' => implode('|', array_map(preg_quote(...), app(ReadableFolders::class)->all())), 'path' => '((conversions|responsive)/)?[a-z0-9\-]+\.[a-z0-9]+'])->middleware('throttle:moved-media')->name('media.renamed');

// A brand page's mirror sits one level below the root like the page itself (ADR-0777, AI-01).
foreach (config()->array('urls.brand_segments') as $mirrorBrandLocale => $mirrorBrandSegment) {
    $isDefaultMirrorLocale = $mirrorBrandLocale === config()->string('store_pages.default_locale');
    Route::get(($isDefaultMirrorLocale ? '/' : '/'.$mirrorBrandLocale.'/').$mirrorBrandSegment.'/{slug}.md', MarkdownMirrorController::class)
        ->where('slug', '[a-z0-9]+(-[a-z0-9]+)*')->defaults('brand', true)->middleware('conditional')->withoutMiddleware('web')->name($isDefaultMirrorLocale ? 'mirror.brand' : 'mirror.brand.'.$mirrorBrandLocale);
}
// A blog category page's mirror sits one level below the root like the page itself (ADR-0803, AI-01).
foreach (config()->array('urls.blog_category_segments') as $mirrorCategoryLocale => $mirrorCategorySegment) {
    $isDefaultCategoryMirrorLocale = $mirrorCategoryLocale === config()->string('store_pages.default_locale');
    Route::get(($isDefaultCategoryMirrorLocale ? '/' : '/'.$mirrorCategoryLocale.'/').$mirrorCategorySegment.'/{slug}.md', MarkdownMirrorController::class)
        ->where('slug', '[a-z0-9]+(-[a-z0-9]+)*')->defaults('blogCategory', true)->middleware('conditional')->withoutMiddleware('web')->name($isDefaultCategoryMirrorLocale ? 'mirror.category' : 'mirror.category.'.$mirrorCategoryLocale);
}
// An author page's mirror sits one level below the root too: the constant section and the address word or public id (ICR-17, AI-01, ADR-0830).
foreach (config()->array('store_pages.pages')['blog.author']['slugs'] as $mirrorAuthorLocale => $mirrorAuthorSegment) {
    $isDefaultMirrorLocale = $mirrorAuthorLocale === config()->string('store_pages.default_locale');
    Route::get(($isDefaultMirrorLocale ? '/' : '/'.$mirrorAuthorLocale.'/').$mirrorAuthorSegment.'/{publicId}.md', MarkdownMirrorController::class)
        ->where('publicId', '[0-9A-Za-z]{26}|[a-z0-9]+(?:-[a-z0-9]+)*')->defaults('slug', '')->middleware('conditional')->withoutMiddleware('web')->name($isDefaultMirrorLocale ? 'mirror.author' : 'mirror.author.'.$mirrorAuthorLocale);
}
Route::get('/{slug}.md', MarkdownMirrorController::class)->where('slug', '[a-z0-9]+(-[a-z0-9]+)*')->middleware('conditional')->withoutMiddleware('web')->name('mirror');
Route::get('/{locale}/{slug}.md', MarkdownMirrorController::class)->where(['locale' => '[a-z]{2}', 'slug' => '[a-z0-9]+(-[a-z0-9]+)*'])->middleware('conditional')->withoutMiddleware('web')->name('mirror.locale');

// The printed fabric catalogues, beside their pages (spec 112).
Route::get('/{slug}.pdf', CatalogPdfController::class)->where('slug', '[a-z0-9]+(-[a-z0-9]+)*')->middleware('conditional')->withoutMiddleware('web')->name('catalog.pdf');
Route::get('/{locale}/{slug}.pdf', CatalogPdfController::class)->where(['locale' => '[a-z]{2}', 'slug' => '[a-z0-9]+(-[a-z0-9]+)*'])->middleware('conditional')->withoutMiddleware('web')->name('catalog.pdf.locale');

Route::fallback(ResolveContentController::class)->name('content');
