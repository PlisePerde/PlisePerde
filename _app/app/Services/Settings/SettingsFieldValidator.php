<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Enums\StaffRole;
use App\Services\Appearance\BrandColour;
use App\Services\Backup\BackupDestinations;
use App\Services\Content\LinkTarget;
use App\Services\Legal\CommercialInfo;
use App\Services\Localization\Locales;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Payments\BankAccountRules;
use App\Services\Pricing\PriceEntryGuard;
use App\Services\Routing\AdminPathValidator;
use App\Services\Routing\ShortLinks;
use App\Services\Routing\SiteUrl;
use App\Services\Security\RateLimitBounds;
use App\Services\Services\DistrictChoices;
use Cron\CronExpression;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The format and range rules of settings fields that carry one (tax number, MERSIS, KEP, order prefix, phone numbers, admin path,
 * company title, e-mail and URL fields, numeric bounds of config/settings_limits.php), kept in one place: the admin form, the
 * brand-migration import and the check before every save all ask it, so a value that cannot be typed in cannot be stored either.
 * An empty value is always acceptable here; "required" is the form's own concern.
 */
final readonly class SettingsFieldValidator
{
    public const string SVG_UPLOAD_KEY = 'security.svg_upload_enabled';

    public const string SITE_URL_KEY = 'general.site_url';

    public const string ADMIN_PATH_KEY = 'security.admin_path';

    public const int COMPANY_TITLE_MAX_LENGTH = 255;

    public const string MFA_ROLES_KEY = 'security.mfa_required_roles';

    public const string BANK_ACCOUNTS_KEY = 'payments.bank_transfer_accounts';

    public const string BACKUP_DESTINATIONS_KEY = 'backup.destinations';

    public const string INDEXABLE_LOCALES_KEY = 'seo.indexable_locales';

    public const string EXCLUDED_DISTRICTS_KEY = 'services.excluded_districts';

    /** Coordinates written with a dot, as map links and structured data need them; the limit is the largest degree (CL-01). */
    private const array COORDINATE_LIMITS = ['contact.latitude' => 90, 'contact.longitude' => 180];

    /** Names that may not be blank and have to fit where they are printed (CN-03). */
    private const array NAME_LENGTHS = ['general.brand_name' => 100, 'general.app_short_name' => 30];

    /** The shapes the measurement tools hand out; anything else would be printed into the page and measure nothing (CO-02). */
    private const array IDENTIFIER_PATTERNS = [
        'integrations.ga4_measurement_id' => '/^G-[A-Z0-9]{4,20}$/D',
        'integrations.gtm_container_id' => '/^GTM-[A-Z0-9]{4,12}$/D',
        // A star score: one to five, with at most one decimal.
        'contact.google_rating' => '/^(?:[1-4](?:\.\d)?|5(?:\.0)?)$/D',
        // A store address, or a lone `#` until the app is in the store (the badge then leads nowhere yet).
        'general.app_store_link' => '/^(?:#|https:\/\/\S+)$/D',
        'general.google_play_link' => '/^(?:#|https:\/\/\S+)$/D',
        'integrations.meta_pixel_id' => '/^\d{3,20}$/D',
        'integrations.adsense_publisher_id' => '/^ca-pub-\d{10,20}$/D',
        'integrations.ahrefs_analytics_key' => '/^[A-Za-z0-9_-]{8,64}$/D',
        // A GSM alphanumeric sender name has at most eleven characters (CR-02).
        'messaging.sms_sender_header' => '/^.{3,11}$/Du',
        // The price receipt's window, "width x height" in whole centimetres (ADR-0840).
        'pricing.receipt_size' => '/^[1-9][0-9]{0,2}x[1-9][0-9]{0,2}$/D',
    ];

    private const string SMTP_KEY = 'messaging.smtp_credentials';

    private const string SENDER_ADDRESS_KEY = 'messaging.mail_from_address';

    private const string SOCIAL_PROFILES_KEY = 'integrations.social_profiles';

    public const string TITLE_TEMPLATE_KEY = 'seo.title_template';

    private const string PAGE_TEMPLATES_KEY = 'seo.page_type_title_templates';

    /** Only the code itself belongs in the tag: a pasted tag or a quote would break the page head (CV-03). */
    private const array VERIFICATION_KEYS = ['seo.google_site_verification', 'seo.bing_site_verification', 'seo.ahrefs_site_verification'];

    private const string VERIFICATION_PATTERN = '/^[^<>"\'\s]{1,200}$/D';

    private const array MONEY_MAP_KEYS = ['shipping.free_shipping_thresholds', 'shipping.sample_envelope_fees'];

    public const string BRAND_COLOUR_KEY = 'appearance.brand_colour';

    public const string ANNOUNCEMENT_KEY = 'appearance.announcement_text';

    public const int ANNOUNCEMENT_LENGTH = 160;

    public const string META_DESCRIPTION_KEY = 'seo.default_meta_description';

    /** The longest default description the form accepts; search engines cut a snippet near 160 characters (the counter turns amber from there). */
    public const int META_DESCRIPTION_LENGTH = 300;

    public const int META_DESCRIPTION_RECOMMENDED = 160;

    public const string ANNOUNCEMENT_LINK_KEY = 'appearance.announcement_link';

    public const string HEADER_HIGHLIGHT_LINK_KEY = 'appearance.header_highlight_link';

    private const string UPLOAD_TYPES_KEY = 'security.allowed_upload_mimes';

    private const string SECURITY_CONTACT_KEY = 'security.security_contact';

    public const string RATE_LIMITS_KEY = 'security.rate_limits';

    private const string CRON_KEY = 'retention.purge_schedule';

    private const string E164_PATTERN = '/^\+[1-9]\d{7,14}$/';

    private const string PHONE_SUFFIX = '_e164';

    /** @var list<string> addresses that are only ever printed for visitors, so they must be encrypted in transit */
    private const array HTTPS_ONLY = ['legal.etbis_verification_url', 'contact.maps_share_url', 'contact.maps_url', 'contact.google_reviews_url', 'general.owner_url'];

    /** Contact lines printed as plain text on pages, documents and the machine-readable mirrors: the longest each may be, and no markup. */
    private const array PLAIN_TEXT_LENGTHS = [
        'contact.phone_display' => 40, 'contact.address_neighbourhood' => 120, 'contact.address_street' => 255, 'contact.address_postal_code' => 20,
        'contact.address_district' => 100, 'contact.address_city' => 100, 'contact.address_country' => 100,
    ];

    public function __construct(private CommercialInfo $commercial, private OrderNumberFormat $orderNumbers, private PriceEntryGuard $priceEntry, private AdminPathValidator $adminPaths, private BankAccountRules $bankAccounts) {}

    /**
     * True when this key has a rule of its own (the form attaches it to the field).
     */
    public function hasFormatRule(string $key): bool
    {
        return $key === self::SECURITY_CONTACT_KEY || in_array($key, self::VERIFICATION_KEYS, true) || isset(self::IDENTIFIER_PATTERNS[$key]) || $key === self::SENDER_ADDRESS_KEY || $key === 'integrations.instagram_profile_url' || isset(self::COORDINATE_LIMITS[$key]) || isset(self::NAME_LENGTHS[$key]) || $key === 'legal.company_title' || $key === self::CRON_KEY || str_ends_with($key, self::PHONE_SUFFIX) || in_array($key, self::HTTPS_ONLY, true) || isset(self::PLAIN_TEXT_LENGTHS[$key]);
    }

    /**
     * Why the value is refused, in the panel's language; null when it is acceptable.
     */
    public function message(string $key, mixed $value): ?string
    {
        if ($this->isValid($key, $value)) {
            return null;
        }

        return match (true) {
            $key === self::RATE_LIMITS_KEY => (string) __('settings_security.limits_out_of_range'),
            $key === self::BRAND_COLOUR_KEY => (string) __('settings_rules.brand_colour'),
            $key === self::UPLOAD_TYPES_KEY => (string) __('settings_rules.upload_types'),
            $key === self::SECURITY_CONTACT_KEY => (string) __('settings_rules.email'),
            $key === self::ANNOUNCEMENT_KEY => (string) __('settings_rules.announcement_length', ['max' => self::ANNOUNCEMENT_LENGTH]),
            $key === self::META_DESCRIPTION_KEY => (string) __('settings_rules.meta_description_length', ['max' => self::META_DESCRIPTION_LENGTH]),
            $key === self::ANNOUNCEMENT_LINK_KEY => (string) __('settings_rules.announcement_link'),
            $key === self::HEADER_HIGHLIGHT_LINK_KEY => (string) __('settings_rules.header_highlight_link'),
            in_array($key, self::VERIFICATION_KEYS, true) => (string) __('settings_rules.verification_code'),
            $key === self::TITLE_TEMPLATE_KEY, $key === self::PAGE_TEMPLATES_KEY => (string) __('settings_rules.title_template', ['variables' => implode(', ', config()->array('seo.title_variables'))]),
            in_array($key, self::MONEY_MAP_KEYS, true) => (string) __('settings_rules.money_map'),
            isset(self::IDENTIFIER_PATTERNS[$key]) => (string) __('settings_rules.identifiers.'.Str::afterLast($key, '.')),
            $key === self::SMTP_KEY => (string) __('settings_rules.smtp_port'),
            $key === self::SENDER_ADDRESS_KEY => (string) __('settings_rules.email'),
            $key === 'integrations.instagram_profile_url', $key === self::SOCIAL_PROFILES_KEY => (string) __('settings_rules.https'),
            isset(self::COORDINATE_LIMITS[$key]) => (string) __('settings_rules.coordinate', ['limit' => self::COORDINATE_LIMITS[$key]]),
            isset(self::NAME_LENGTHS[$key]) => (string) __('settings_rules.name_length', ['max' => self::NAME_LENGTHS[$key]]),
            $key === 'legal.company_title' => (string) __('settings_rules.too_long', ['max' => self::COMPANY_TITLE_MAX_LENGTH]),
            str_ends_with($key, self::PHONE_SUFFIX) => (string) __('settings_rules.e164'),
            in_array($key, self::HTTPS_ONLY, true) => (string) __('settings_rules.https'),
            isset(self::PLAIN_TEXT_LENGTHS[$key]) => (string) __('settings_rules.plain_text', ['max' => self::PLAIN_TEXT_LENGTHS[$key]]),
            $key === self::CRON_KEY => (string) __('settings_rules.cron'),
            $key === self::BANK_ACCOUNTS_KEY => (string) __('settings_rules.bank_accounts.'.(is_array($value) ? $this->bankAccounts->refusal($value) : 'iban')),
            $key === self::BACKUP_DESTINATIONS_KEY => (string) __('settings_rules.backup_destinations', ['allowed' => implode(', ', BackupDestinations::allowed())]),
            $key === self::INDEXABLE_LOCALES_KEY => (string) __('settings_rules.indexable_default', ['locale' => app(Locales::class)->default()->code]),
            $key === self::EXCLUDED_DISTRICTS_KEY => (string) __('settings_rules.districts'),
            $key === self::MFA_ROLES_KEY => (string) __('settings_rules.mfa_baseline', ['roles' => implode(', ', array_map(static fn (string $role): string => StaffRole::from($role)->label(), StaffRole::mfaBaseline()))]),
            default => (string) __('settings_rules.invalid'),
        };
    }

    /**
     * Whether a whole number lies inside its allowed range (config/settings_limits.php; never negative without a rule saying so).
     */
    public function isInRange(string $key, int $value): bool
    {
        [$minimum, $maximum] = $this->range($key);

        return $value >= $minimum && ($maximum === null || $value <= $maximum);
    }

    /**
     * @return array{int, int|null}
     */
    public function range(string $key): array
    {
        $minimum = config('settings_limits.'.$key.'.min');
        $maximum = config('settings_limits.'.$key.'.max');

        return [is_int($minimum) ? $minimum : 0, is_int($maximum) ? $maximum : null];
    }

    public function isValid(string $key, mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (is_int($value)) {
            return $this->isInRange($key, $value);
        }

        $name = Str::afterLast($key, '.');

        return match (true) {
            // Only the types the shop knows how to check (config/uploads.php); security.txt needs an address that reaches someone.
            $key === self::RATE_LIMITS_KEY => is_array($value) && RateLimitBounds::accepts($value),
            $key === self::BRAND_COLOUR_KEY => is_string($value) && app(BrandColour::class)->isReadable($value),
            $key === self::UPLOAD_TYPES_KEY => is_array($value) && array_diff(array_map(strval(...), $value), self::knownUploadTypes()) === [],
            $key === self::SECURITY_CONTACT_KEY => $this->passes(is_string($value) ? (string) preg_replace('/^mailto:/', '', $value) : $value, 'email'),
            // The bar is one line on a phone (CJ-03).
            $key === self::ANNOUNCEMENT_KEY => is_array($value) && array_all($value, static fn (mixed $text): bool => mb_strlen((string) $text) <= self::ANNOUNCEMENT_LENGTH),
            $key === self::META_DESCRIPTION_KEY => is_array($value) && array_all($value, static fn (mixed $text): bool => is_string($text) && mb_strlen($text) <= self::META_DESCRIPTION_LENGTH && $text === strip_tags($text)),
            // Only a page of this site: the bar must never send a visitor somewhere else.
            $key === self::ANNOUNCEMENT_LINK_KEY, $key === self::HEADER_HIGHLIGHT_LINK_KEY => is_array($value) && array_all($value, static fn (mixed $path): bool => trim((string) $path) === '' || app(ShortLinks::class)->isSitePath(trim((string) $path))),
            in_array($key, self::VERIFICATION_KEYS, true) => is_string($value) && preg_match(self::VERIFICATION_PATTERN, $value) === 1,
            $key === self::TITLE_TEMPLATE_KEY => is_array($value) && SeoTemplateRules::acceptsLanguages($value),
            $key === self::PAGE_TEMPLATES_KEY => is_array($value) && SeoTemplateRules::acceptsPageTypes($value),
            // CX-03: a negative amount or an unknown currency is refused wherever the value comes from.
            in_array($key, self::MONEY_MAP_KEYS, true) => is_array($value) && $this->isMoneyMap($value),
            isset(self::IDENTIFIER_PATTERNS[$key]) => is_string($value) && preg_match(self::IDENTIFIER_PATTERNS[$key], $value) === 1,
            // A port outside 1-65535 can never connect; a blank port keeps the mailer's own default.
            $key === self::SMTP_KEY => is_array($value) && $this->isSmtpPort($value['port'] ?? null),
            $key === self::SENDER_ADDRESS_KEY => $this->passes($value, 'email'),
            $key === 'integrations.instagram_profile_url' => $this->isHttps($value),
            $key === self::SOCIAL_PROFILES_KEY => is_array($value) && array_all($value, fn (mixed $address): bool => in_array($address, [null, '', LinkTarget::PLACEHOLDER], true) || $this->isHttps($address)),
            isset(self::COORDINATE_LIMITS[$key]) => is_string($value) && preg_match('/^-?\d{1,3}(\.\d+)?$/D', $value) === 1 && abs((float) $value) <= self::COORDINATE_LIMITS[$key],
            isset(self::NAME_LENGTHS[$key]) => is_string($value) && trim($value) !== '' && mb_strlen($value) <= self::NAME_LENGTHS[$key],
            $key === self::BANK_ACCOUNTS_KEY => is_array($value) && $this->bankAccounts->refusal($value) === null,
            $key === self::BACKUP_DESTINATIONS_KEY => is_array($value) && array_all($value, static fn (mixed $name): bool => in_array($name, BackupDestinations::allowed(), true)),
            // Without the main language in the list the whole site would be closed to search engines.
            $key === self::INDEXABLE_LOCALES_KEY => is_array($value) && in_array(app(Locales::class)->default()->code, $value, true),
            // A code that names no district would exclude nothing without anyone noticing.
            $key === self::EXCLUDED_DISTRICTS_KEY => is_array($value) && count(DistrictChoices::labels(array_values(array_map(strval(...), $value)))) === count(array_unique($value)),
            $key === self::MFA_ROLES_KEY => is_array($value) && $this->isMfaRoleList($value),
            $key === self::SITE_URL_KEY => is_string($value) && SiteUrl::isAcceptable($value),
            $key === self::ADMIN_PATH_KEY => is_string($value) && $this->adminPaths->isValid($value),
            // SEC-52: the switch stays off until an approved SVG sanitizer package exists; SafeUpload refuses SVG whatever the value.
            $key === self::SVG_UPLOAD_KEY => $value === false,
            // Spec 062, KK-06: VAT-included prices only while every tax class has a home rate.
            $key === 'tax.prices_include_tax' => $value === false || $this->priceEntry->refusal() === null,
            $key === self::CRON_KEY => is_string($value) && CronExpression::isValidExpression($value),
            $key === 'legal.company_title' => is_string($value) && mb_strlen($value) <= self::COMPANY_TITLE_MAX_LENGTH,
            str_ends_with($name, self::PHONE_SUFFIX) => is_string($value) && preg_match(self::E164_PATTERN, $value) === 1,
            in_array($key, self::HTTPS_ONLY, true) => $this->isHttps($value),
            isset(self::PLAIN_TEXT_LENGTHS[$key]) => is_string($value) && mb_strlen($value) <= self::PLAIN_TEXT_LENGTHS[$key] && $value === strip_tags($value),

            $key === 'legal.tax_number' => is_string($value) && $this->commercial->validTaxNumber($value),
            $key === 'legal.mersis_number' => is_string($value) && $this->commercial->validMersis($value),
            $key === 'legal.kep_address' => is_string($value) && $this->commercial->validKep($value),
            // MUS-50: ASCII capitals only, so no Turkish case rule and no clash with the identifier detection.
            $key === 'general.dealer_code_prefix' => is_string($value) && $this->isDealerPrefix($value),
            $key === 'general.dealer_code_previous_prefixes' => is_array($value) && array_all($value, fn (mixed $prefix): bool => is_string($prefix) && $this->isDealerPrefix($prefix)),
            $key === 'orders.number_prefix' => is_string($value) && $this->orderNumbers->isValidPrefix(Str::upper(trim($value))),
            str_ends_with($name, 'email') => $this->passes($value, 'email'),
            str_ends_with($name, '_url') => $this->passes($value, 'url'),
            default => true,
        };
    }

    /**
     * @param  array<mixed>  $roles
     */
    private function isMfaRoleList(array $roles): bool
    {
        return array_all($roles, fn (mixed $role): bool => in_array($role, StaffRole::names(), true))
            && array_diff(StaffRole::mfaBaseline(), $roles) === [];
    }

    private function isDealerPrefix(string $prefix): bool
    {
        return preg_match('/^[A-Z]+$/D', $prefix) === 1;
    }

    /**
     * @param  array<mixed>  $map  currency code => amount in minor units
     */
    private function isMoneyMap(array $map): bool
    {
        $known = DB::table('currencies')->pluck('code')->all();

        return array_all($map, static fn (mixed $amount, int|string $currency): bool => is_int($amount) && $amount >= 0 && in_array($currency, $known, true));
    }

    /**
     * @return list<string>
     */
    public static function knownUploadTypes(): array
    {
        return array_values(array_unique(array_merge(...array_values(array_map(static fn (mixed $types): array => array_map(strval(...), (array) $types), config()->array('uploads.extensions'))))));
    }

    private function isHttps(mixed $value): bool
    {
        return is_string($value) && str_starts_with($value, 'https://') && $this->passes($value, 'url');
    }

    private function passes(mixed $value, string $rule): bool
    {
        return is_string($value) && Validator::make(['value' => $value], ['value' => $rule])->passes();
    }

    private function isSmtpPort(mixed $port): bool
    {
        if ($port === null || $port === '') {
            return true;
        }

        return is_numeric($port) && (string) (int) $port === trim((string) $port) && (int) $port >= 1 && (int) $port <= 65535;
    }
}
