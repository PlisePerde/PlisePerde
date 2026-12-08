<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\PaymentMethod;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Legal\CommercialInfo;
use App\Services\Legal\DemoCompanyInfo;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Payments\EnabledCardMethod;
use App\Services\Routing\AdminPath;
use App\Services\Store\EtbisBadge;
use App\Settings\GeneralSettings;
use App\Settings\PaymentSettings;
use App\Settings\RetentionSettings;
use App\Settings\ShippingSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Boost\BoostServiceProvider;

/**
 * Pre-launch checklist: what must be true before real customers can order. Each failure names the gap; the command
 * exits non-zero so a deploy script can stop on it.
 */
final readonly class LaunchReadiness
{
    /** Log levels are ASCII words, so a locale-blind ASCII fold is correct here. */
    private const string UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const string LOWER = 'abcdefghijklmnopqrstuvwxyz';

    /** @var list<string> */
    private const array VERBOSE_LEVELS = ['debug', 'info'];

    public function __construct(private Locales $locales, private PaymentSettings $payments, private EnabledCardMethod $cardMethod, private ReleaseGateChecks $gate, private CommercialInfo $commercial, private AdminPath $adminPath, private GeneralSettings $general) {}

    /**
     * @return list<string> human-readable problems; empty when ready
     */
    public function problems(): array
    {
        $problems = [];

        foreach (app(DemoCompanyInfo::class)->present() as $key) {
            $problems[] = "{$key} still holds a stand-in value: run demo:company-info clear and enter the real detail.";
        }

        if (config()->boolean('app.debug')) {
            $problems[] = 'APP_DEBUG is on.';
        }

        if (app()->isProduction()) {
            array_push($problems, ...$this->productionBuildProblems());
        }

        foreach (array_diff(app(ShippingSettings::class)->enabled_carriers, array_keys(config()->array('shipping.carriers'))) as $carrier) {
            $problems[] = "Carrier {$carrier} is switched on but has no driver: tracking and labels do not work for it, shipments must be handed over and confirmed by hand (TD-019).";
        }

        if (config()->boolean('payments.use_fake_hosted')) {
            $problems[] = 'PAYMENTS_USE_FAKE_HOSTED is on: card orders would go to the fake payment form instead of the real provider.';
        }

        if (! config()->boolean('session.encrypt')) {
            $problems[] = 'SESSION_ENCRYPT is off.';
        }

        if (trim(config()->string('security.trusted_proxies')) === '') {
            $problems[] = 'TRUSTED_PROXIES is empty: forwarded client IPs and CDN headers are not believed.';
        }

        if (trim(config()->string('security.trusted_proxies')) === '*' && ! config()->boolean('security.trusted_proxies_origin_locked')) {
            $problems[] = 'TRUSTED_PROXIES is "*" but TRUSTED_PROXIES_ORIGIN_LOCKED is off: forged X-Forwarded-For could bypass IP rate limits.';
        }

        foreach ($this->verboseLogChannels() as $channel) {
            $problems[] = "Log channel {$channel} writes debug or info records: set LOG_LEVEL to warning or above.";
        }

        if (! in_array('daily', $this->logChannels(), true)) {
            $problems[] = 'Logs are not rotated daily: set LOG_STACK=daily so LOG_DAILY_DAYS limits how long records are kept (monitoring.md section 6).';
        }

        if (config()->string('mail.default') === 'failover' && in_array('log', (array) config('mail.mailers.failover.mailers'), true)) {
            $problems[] = 'MAIL_MAILER failover falls back to the log transport: one-time codes and single-use links would be written to a file.';
        }

        if ($this->adminPath->current() === $this->adminPath->default()) {
            $problems[] = 'The admin path is still the default "'.$this->adminPath->default().'": set a hard-to-guess security.admin_path on the live shop (RS-006, ADM-05).';
        }

        if (! app()->isProduction()) {
            $problems[] = 'APP_ENV is not production.';
        }

        if (config()->string('mail.default') === 'log') {
            $problems[] = 'MAIL_MAILER is "log": customers would receive no e-mail.';
        }

        foreach ($this->locales->active() as $locale) {
            foreach (DB::table('legal_documents')->get() as $document) {
                $published = DB::table('legal_document_versions')->where('legal_document_id', $document->id)->where('locale', $locale->code)->where('status', 'published')->exists();

                if (! $published) {
                    $problems[] = "Legal document {$document->code_key} has no published version in {$locale->code}.";
                }
            }
        }

        foreach (DB::table('legal_document_versions')->join('legal_documents', 'legal_documents.id', '=', 'legal_document_versions.legal_document_id')->where('legal_document_versions.status', 'published')->where('legal_document_versions.body', 'like', '%Lorem ipsum%')->get(['legal_documents.code_key', 'legal_document_versions.locale']) as $placeholder) {
            $problems[] = "Legal document {$placeholder->code_key} is published in {$placeholder->locale} with placeholder (lorem ipsum) text.";
        }

        foreach ($this->draftNoticeProblems() as $problem) {
            $problems[] = $problem;
        }

        foreach ($this->commercial->problems() as $key) {
            $problems[] = "Commercial detail missing or invalid: {$key} (TCB-05).";
        }

        if (app(RetentionSettings::class)->consent_proof_retention_years === null && blank(app(RetentionSettings::class)->lawyer_confirmed_on)) {
            $problems[] = 'retention.consent_proof_retention_years is empty and retention.lawyer_confirmed_on is not set: the privacy notice states a period but consent proof is never purged (data-retention.md §2, Q-67).';
        }

        $anyMethod = $this->cardMethod->current() instanceof PaymentMethod || ($this->payments->bank_transfer_enabled && $this->payments->bank_transfer_accounts !== []);

        if (! $anyMethod) {
            $problems[] = 'No payment method is enabled and configured.';
        }

        if (DB::table('products')->where('status', 'published')->doesntExist()) {
            $problems[] = 'No published product.';
        }

        if ($this->general->dealer_number_start === null && DB::table('users')->whereNotNull('dealer_number')->doesntExist()) {
            $problems[] = 'general.dealer_number_start is empty: the first dealer number would silently be 1; enter the first number before a dealer is created (Q-66, seeding.md).';
        }

        if (app(EtbisBadge::class)->resolve() === null) {
            $problems[] = 'The ETBIS badge is missing: upload legal.etbis_badge_image and set an https legal.etbis_verification_url (TCB-12).';

        }

        $problems = [...$problems, ...app(ProductSafetyCheck::class)->problems(), ...app(ServiceAndCapacityCheck::class)->problems(), ...app(ShippingDataCheck::class)->problems(), ...app(UnrecipedProductCheck::class)->problems(), ...$this->missingBrandAndPhotos(), ...$this->numberedSlugProblems()];

        return [...$problems, ...$this->gate->problems()];
    }

    /**
     * Published legal texts that still carry the staff-only drafting note (TD-005, TD-013, TD-161, TD-199).
     *
     * @return list<string>
     */
    private function draftNoticeProblems(): array
    {
        $problems = [];

        foreach ((array) config('legal.draft_notice_markers', []) as $marker) {
            $rows = DB::table('legal_document_versions')->join('legal_documents', 'legal_documents.id', '=', 'legal_document_versions.legal_document_id')
                ->where('legal_document_versions.status', 'published')->where('legal_document_versions.body', 'like', '%'.$marker.'%')
                ->get(['legal_documents.code_key', 'legal_document_versions.locale']);

            foreach ($rows as $row) {
                $problems[] = "Legal document {$row->code_key} is published in {$row->locale} with the draft notice \"{$marker}\": publish the lawyer-approved text.";
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * A product or category address that ends in a counter ("-2") got it because another page of the language already holds the plain
     * address (SlugRegistry); the live address is permanent, so the translation is renamed first (TD-164).
     *
     * @return list<string>
     */
    private function numberedSlugProblems(): array
    {
        $rows = DB::table('slugs')->where(static fn (Builder $query) => $query->whereNotNull('product_id')->orWhereNotNull('category_id'))
            ->orderBy('locale')->orderBy('slug')->get(['locale', 'slug']);

        return array_values($rows->filter(static fn (object $row): bool => preg_match('/-\d{1,2}$/', (string) $row->slug) === 1)
            ->map(static fn (object $row): string => "Address {$row->locale}:{$row->slug} ends in a counter: rename the product or category translation so the plain, readable address is used (TD-164).")
            ->all());
    }

    /**
     * The identity and the photographs only the shop owner can provide (Q-13, Q-17): the launch waits for them.
     *
     * @return list<string>
     */
    private function missingBrandAndPhotos(): array
    {
        $problems = [];

        foreach (['logo' => $this->general->logo, 'favicon' => $this->general->favicon] as $key => $path) {
            if ($path === null || $path === '') {
                $problems[] = "No brand {$key} is uploaded (general.{$key}, Q-13).";
            }
        }

        $morph = (new Product)->getMorphClass();
        $bare = DB::table('products')->where('status', PublicationStatus::Published->value)->whereNotExists(static fn (Builder $query) => $query->from('media')
            ->whereColumn('media.model_id', 'products.id')->where('media.model_type', $morph)->where('media.collection_name', Product::GALLERY_COLLECTION))->count();

        if ($bare > 0) {
            $problems[] = "Published products without a photograph: {$bare} (Q-17).";
        }

        return $problems;
    }

    /**
     * What a production server must not carry (TD-251, TD-055): the development packages (their debug endpoints answer on a live site)
     * and an application URL whose host differs from the site address setting (links of mails and queued jobs would point away).
     *
     * @return list<string>
     */
    private function productionBuildProblems(): array
    {
        $problems = [];

        if (class_exists(BoostServiceProvider::class)) {
            $problems[] = 'Development packages are installed (Laravel Boost): deploy with composer install --no-dev --optimize-autoloader.';
        }

        $appHost = parse_url(config()->string('app.url'), PHP_URL_HOST);
        $siteHost = parse_url($this->general->site_url, PHP_URL_HOST);

        if (is_string($appHost) && is_string($siteHost) && preg_replace('/^www\./i', '', app(TurkishText::class)->lower($appHost, 'en')) !== preg_replace('/^www\./i', '', app(TurkishText::class)->lower($siteHost, 'en'))) {
            $problems[] = "APP_URL ({$appHost}) and the site address setting ({$siteHost}) name different hosts: set APP_URL to the live address.";
        }

        return $problems;
    }

    /**
     * @return list<string> names of the channels in use whose level lets debug or info records through
     */
    private function verboseLogChannels(): array
    {
        return array_values(array_filter(
            $this->logChannels(),
            static fn (string $channel): bool => in_array(strtr((string) config('logging.channels.'.$channel.'.level', 'debug'), self::UPPER, self::LOWER), self::VERBOSE_LEVELS, true),
        ));
    }

    /**
     * @return list<string> names of the channels the default log channel writes to
     */
    private function logChannels(): array
    {
        $default = config()->string('logging.default');
        $channels = $default === 'stack' ? (array) config('logging.channels.stack.channels') : [$default];

        return array_values(array_map(strval(...), $channels));
    }
}
