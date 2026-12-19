<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Enums\StaffRole;
use App\Filament\Support\AdminMultiFactor;
use App\Services\Backup\BackupDestinations;
use App\Services\Localization\Locales;
use App\Services\Regions\RegionEstimator;
use App\Services\Search\SearchCorpus;
use App\Services\Settings\Structured\AppointmentMinutesField;
use App\Services\Settings\Structured\BackInStockVisibilityField;
use App\Services\Settings\Structured\BankAccountsField;
use App\Services\Settings\Structured\DataTransfersField;
use App\Services\Settings\Structured\GroupedCredentialsField;
use App\Services\Settings\Structured\IysCredentialsField;
use App\Services\Settings\Structured\ListingFiltersField;
use App\Services\Settings\Structured\MerchantCustomLabelsField;
use App\Services\Settings\Structured\MoneyByCurrencyField;
use App\Services\Settings\Structured\OpeningHoursField;
use App\Services\Settings\Structured\PageTypeLimitsField;
use App\Services\Settings\Structured\PageTypeTemplatesField;
use App\Services\Settings\Structured\RateLimitsField;
use App\Services\Settings\Structured\SmtpCredentialsField;
use App\Services\Settings\Structured\SpecialHoursField;
use App\Services\Settings\Structured\StructuredField;
use App\Services\Store\SocialProfiles;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;

/**
 * Chooses the form component of an array-typed setting and converts its value between the stored array and the form state.
 * Settings that are not listed stay JSON documents (nested structures such as opening hours or rate limits).
 */
final readonly class SettingsArrayFields
{
    /** Maps whose values are library file ids: an empty choice is no entry (0 is not a file). */
    private const array MEDIA_MAP_KEYS = ['legal.guarantee_notice_media_ids'];

    private const array KINDS = [
        'general.brand_slogan' => ArrayFieldKind::LocalizedText,
        'general.footer_description' => ArrayFieldKind::LocalizedLongText,
        'cart.room_suggestions' => ArrayFieldKind::LocalizedText,
        'contact.form_topics' => ArrayFieldKind::LocalizedLongText,
        'legal.additional_cookies' => ArrayFieldKind::LocalizedLongText,
        'catalog.listing_sorts' => ArrayFieldKind::StringList,
        'catalog.size_units' => ArrayFieldKind::StringList,
        'pricing.atlas_sizes' => ArrayFieldKind::StringList,
        'pricing.calculator_examples' => ArrayFieldKind::StringList,
        'pricing.grid_widths_cm' => ArrayFieldKind::IntList,
        'pricing.grid_heights_cm' => ArrayFieldKind::IntList,
        'returns.measure_guarantee_terms' => ArrayFieldKind::LocalizedLongText,
        'services.sample_dispatch_text' => ArrayFieldKind::LocalizedText,
        'appearance.payment_mark_media_ids' => ArrayFieldKind::IntList,
        'cart.measure_confirmation_text' => ArrayFieldKind::LocalizedLongText,
        'legal.chamber_name' => ArrayFieldKind::LocalizedText,
        'legal.guarantee_notice_media_ids' => ArrayFieldKind::IntMap,
        'seo.title_template' => ArrayFieldKind::LocalizedText,
        'appearance.announcement_text' => ArrayFieldKind::LocalizedLongText,
        'appearance.announcement_link' => ArrayFieldKind::LocalizedText,
        'appearance.header_highlight_text' => ArrayFieldKind::LocalizedText,
        'appearance.header_highlight_link' => ArrayFieldKind::LocalizedText,
        'appearance.made_to_measure_badge_text' => ArrayFieldKind::LocalizedText,
        'appearance.new_badge_text' => ArrayFieldKind::LocalizedText,
        'maintenance.message' => ArrayFieldKind::LocalizedLongText,
        'contact.holiday_notice' => ArrayFieldKind::LocalizedLongText,
        'contact.showroom_info' => ArrayFieldKind::LocalizedLongText,
        'seo.default_meta_description' => ArrayFieldKind::LocalizedLongText,
        'automations.abandoned_cart_offsets_hours' => ArrayFieldKind::IntList,
        'automations.bank_transfer_reminder_offsets_hours' => ArrayFieldKind::IntList,
        'automations.appointment_reminder_hours' => ArrayFieldKind::IntList,
        'automations.retry_backoff_minutes' => ArrayFieldKind::IntList,
        'services.service_provinces' => ArrayFieldKind::IntList,
        'automations.abandoned_cart_channel_order' => ArrayFieldKind::StringList,
        'backup.destinations' => ArrayFieldKind::StringList,
        'payments.cash_on_delivery_product_types' => ArrayFieldKind::StringList,
        'regions.detection_order' => ArrayFieldKind::StringList,
        'regions.locale_countries' => ArrayFieldKind::LocalizedText,
        'security.mfa_required_roles' => ArrayFieldKind::StringList,
        'security.allowed_upload_mimes' => ArrayFieldKind::StringList,
        'seo.indexable_locales' => ArrayFieldKind::StringList,
        'seo.previous_brand_names' => ArrayFieldKind::StringList,
        'general.dealer_code_previous_prefixes' => ArrayFieldKind::StringList,
        'general.dealer_extra_countries' => ArrayFieldKind::StringList,
        'general.dealer_featured_countries' => ArrayFieldKind::StringList,
        // File paths; the upload field itself comes from SettingsPickerFields.
        'general.pwa_screenshots' => ArrayFieldKind::StringList,
        'services.excluded_districts' => ArrayFieldKind::StringList,
        'shipping.enabled_carriers' => ArrayFieldKind::StringList,
        'search.suggest_limit_per_group' => ArrayFieldKind::IntMap,
        'search.typo_max_distance' => ArrayFieldKind::IntMap,
        'search.content_types' => ArrayFieldKind::StringList,
        'search.popular_pinned' => ArrayFieldKind::LocalizedLongText,
        'search.popular_hidden' => ArrayFieldKind::LocalizedLongText,
        'seo.html_budget_kilobytes' => ArrayFieldKind::Structured,
        'seo.min_content_words' => ArrayFieldKind::Structured,
        'shipping.free_shipping_thresholds' => ArrayFieldKind::Structured,
        'ai_bots.rules' => ArrayFieldKind::StringMap,
        'integrations.social_profiles' => ArrayFieldKind::StringMap,
        'integrations.social_order' => ArrayFieldKind::StringList,
        'documents.qr_link_ttl_days' => ArrayFieldKind::IntMap,
        'services.appointment_slot_minutes' => ArrayFieldKind::Structured,
        'shipping.sample_envelope_fees' => ArrayFieldKind::Structured,
        'appearance.product_card_options' => ArrayFieldKind::BoolMap,
        'contact.opening_hours' => ArrayFieldKind::Structured,
        'contact.special_hours' => ArrayFieldKind::Structured,
        'legal.data_transfers' => ArrayFieldKind::Structured,
        'security.rate_limits' => ArrayFieldKind::Structured,
        'payments.bank_transfer_accounts' => ArrayFieldKind::Structured,
        'seo.page_type_title_templates' => ArrayFieldKind::Structured,
        'seo.merchant_custom_labels' => ArrayFieldKind::Structured,
        'appearance.back_in_stock_visibility' => ArrayFieldKind::Structured,
        'appearance.listing_filters' => ArrayFieldKind::Structured,
        'messaging.smtp_credentials' => ArrayFieldKind::Structured,
        'messaging.iys_credentials' => ArrayFieldKind::Structured,
        'backup.destination_credentials' => ArrayFieldKind::Structured,
        'shipping.carrier_credentials' => ArrayFieldKind::Structured,
    ];

    /** @var array<string, class-string<StructuredField>> */
    private const array STRUCTURED = [
        'contact.opening_hours' => OpeningHoursField::class,
        'contact.special_hours' => SpecialHoursField::class,
        'legal.data_transfers' => DataTransfersField::class,
        'security.rate_limits' => RateLimitsField::class,
        'payments.bank_transfer_accounts' => BankAccountsField::class,
        'seo.page_type_title_templates' => PageTypeTemplatesField::class,
        'seo.html_budget_kilobytes' => PageTypeLimitsField::class,
        'seo.min_content_words' => PageTypeLimitsField::class,
        'seo.merchant_custom_labels' => MerchantCustomLabelsField::class,
        'appearance.back_in_stock_visibility' => BackInStockVisibilityField::class,
        'appearance.listing_filters' => ListingFiltersField::class,
        'messaging.smtp_credentials' => SmtpCredentialsField::class,
        'messaging.iys_credentials' => IysCredentialsField::class,
        'backup.destination_credentials' => GroupedCredentialsField::class,
        'shipping.carrier_credentials' => GroupedCredentialsField::class,
        'shipping.free_shipping_thresholds' => MoneyByCurrencyField::class,
        'shipping.sample_envelope_fees' => MoneyByCurrencyField::class,
        'services.appointment_slot_minutes' => AppointmentMinutesField::class,
    ];

    private const string UPLOAD_TYPES_KEY = 'security.allowed_upload_mimes';

    private const string DETECTION_ORDER_KEY = 'regions.detection_order';

    private const string BOT_RULES_KEY = 'ai_bots.rules';

    private const string SOCIAL_ORDER_KEY = 'integrations.social_order';

    private const string SEARCH_TYPES_KEY = 'search.content_types';

    private const string BOT_ALLOW = 'allow';

    private const string BOT_DISALLOW = 'disallow';

    /** Maps whose keys are a fixed set; every other map lets staff add and remove keys. */
    private const array FIXED_KEY_MAPS = [
        'search.suggest_limit_per_group',
        'search.typo_max_distance',
    ];

    public function __construct(private Locales $locales) {}

    public function kind(string $key): ArrayFieldKind
    {
        return self::KINDS[$key] ?? ArrayFieldKind::Json;
    }

    /**
     * @param  array<mixed>  $current  the stored value, used to flag the languages that have no text (SET-09)
     */
    public function component(string $key, string $label, array $current = []): ?Component
    {
        if ($key === self::UPLOAD_TYPES_KEY) {
            $types = SettingsFieldValidator::knownUploadTypes();

            return Select::make($key)->label($label)->multiple()->native(false)->options(array_combine($types, $types))->helperText((string) __('settings_form.upload_types_hint'));
        }

        if ($key === self::DETECTION_ORDER_KEY) {
            // A fixed set put in order by choosing: a mistyped source would be skipped without a word (CT-02).
            return Select::make($key)->label($label)->multiple()->reorderable()->native(false)
                ->options(static fn (): array => array_combine(RegionEstimator::SOURCES, array_map(static fn (string $source): string => (string) __('settings_form.detection_sources.'.$source), RegionEstimator::SOURCES)))
                ->helperText((string) __('settings_form.detection_order_hint'));
        }

        if ($key === self::SOCIAL_ORDER_KEY) {
            return Select::make($key)->label($label)->multiple()->reorderable()->native(false)
                ->options(SocialProfiles::networks())
                ->helperText((string) __('settings_form.social_order_hint'));
        }

        if ($key === self::SEARCH_TYPES_KEY) {
            // A fixed set of types: a mistyped one would silently never be searched.
            return Select::make($key)->label($label)->multiple()->native(false)
                ->options(static fn (): array => array_combine(SearchCorpus::TYPES, array_map(static fn (string $type): string => (string) __('settings_form.search_types.'.$type), SearchCorpus::TYPES)))
                ->helperText((string) __('settings_hints.search.content_types'));
        }

        if ($key === SettingsFieldValidator::MFA_ROLES_KEY) {
            // Picked from the real staff roles: a mistyped role name would silently switch the second factor off for that role.
            return Select::make($key)->label($label)->multiple()->native(false)
                ->options(array_combine(StaffRole::names(), array_map(static fn (StaffRole $role): string => $role->label(), StaffRole::cases())))
                ->helperText((string) __('settings_hints.security.mfa_required_roles_baseline'))
                // The environment flag decides whether the roles below are asked for a code at all; without this line the list reads as in force (TD-195).
                ->hint(static fn (): ?string => AdminMultiFactor::isRequired() ? null : (string) __('settings_hints.security.mfa_env_off'))->hintColor('warning')
                ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($key): void {
                    // An empty selection is refused too: the validator treats only null and '' as "no value".
                    $message = app(SettingsFieldValidator::class)->message($key, is_array($value) ? array_values($value) : []);

                    if ($message !== null) {
                        $fail($message);
                    }
                });
        }

        if ($key === SettingsFieldValidator::BACKUP_DESTINATIONS_KEY) {
            return Select::make($key)->label($label)->multiple()->native(false)
                ->options(array_combine(BackupDestinations::allowed(), array_map(BackupDestinations::label(...), BackupDestinations::allowed())))
                ->helperText((string) __('settings_hints.backup.destinations_choice'));
        }

        if ($key === SettingsFieldValidator::INDEXABLE_LOCALES_KEY) {
            return Select::make($key)->label($label)->multiple()->native(false)
                ->options($this->locales->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => (string) $locale->name])->all())
                ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($key): void {
                    $message = app(SettingsFieldValidator::class)->message($key, is_array($value) ? array_values($value) : []);

                    if ($message !== null) {
                        $fail($message);
                    }
                });
        }

        if ($key === 'general.dealer_code_previous_prefixes') {
            // MUS-50: history entries are ASCII capitals like the current prefix.
            return TagsInput::make($key)->label($label)->reorderable()->trim()->nestedRecursiveRules(['regex:/^[A-Z]+$/D'])->helperText(__('settings_form.list_hint'));
        }

        if ($key === 'pricing.atlas_sizes' || $key === 'pricing.calculator_examples') {
            // ADR-0826, ADR-0841: "width x height" in whole centimetres; the price map opens at the first, the calculator's example
            // table lists them in this order.
            return TagsInput::make($key)->label($label)->reorderable()->trim()->nestedRecursiveRules(['regex:/^[1-9][0-9]{0,2}x[1-9][0-9]{0,2}$/D'])->helperText(__('settings_form.list_hint'));
        }

        if ($key === self::BOT_RULES_KEY) {
            return $this->botRules($key, $label);
        }

        return match ($this->kind($key)) {
            ArrayFieldKind::LocalizedText => $this->localized($key, $label, false, $current),
            ArrayFieldKind::LocalizedLongText => $this->localized($key, $label, true, $current),
            ArrayFieldKind::IntList => TagsInput::make($key)->label($label)->reorderable()->nestedRecursiveRules(['integer'])->helperText(__('settings_form.list_hint')),
            ArrayFieldKind::StringList => TagsInput::make($key)->label($label)->reorderable()->trim()->helperText(__('settings_form.list_hint')),
            ArrayFieldKind::IntMap => $this->map($key, $label, true),
            ArrayFieldKind::StringMap => $this->map($key, $label, false),
            ArrayFieldKind::BoolMap => KeyValue::make($key)->label($label)->keyLabel(__('settings_form.map_key'))->valueLabel(__('settings_form.bool_value'))->helperText(__('settings_form.bool_hint')),
            ArrayFieldKind::Structured => $this->structured($key)->component($key, $label),
            ArrayFieldKind::Json => null,
        };
    }

    /**
     * @return array<mixed>|string|null
     */
    public function toState(string $key, mixed $value): array|string|null
    {
        if ($key === self::BOT_RULES_KEY) {
            // A bot added to the list later shows as allowed, which is how robots.txt treats it (AI-21).
            return array_map(static fn (array $bot): string => is_array($value) && ($value[$bot['name']] ?? null) === self::BOT_DISALLOW ? self::BOT_DISALLOW : self::BOT_ALLOW, $this->bots());
        }

        if ($this->kind($key) === ArrayFieldKind::Json) {
            return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
        }

        if ($this->kind($key) === ArrayFieldKind::BoolMap) {
            return is_array($value) ? array_map(static fn (mixed $flag): string => $flag ? '1' : '0', $value) : null;
        }

        if ($this->kind($key) === ArrayFieldKind::Structured) {
            return is_array($value) ? $this->structured($key)->toState($value) : null;
        }

        if ($this->kind($key) === ArrayFieldKind::IntMap && is_array($value) && in_array($key, self::MEDIA_MAP_KEYS, true)) {
            // A map saved before empty choices were dropped holds 0 for a language without a picture, which no picker offers.
            return array_filter($value, static fn (mixed $id): bool => (int) $id > 0);
        }

        return is_array($value) ? $value : null;
    }

    /**
     * @param  array<mixed>|null  $existing  the stored value, so languages that are no longer active are not lost
     * @return array<mixed>
     */
    public function fromState(string $key, mixed $state, ?array $existing): array
    {
        $state = is_array($state) ? $state : [];

        return match ($this->kind($key)) {
            ArrayFieldKind::LocalizedText, ArrayFieldKind::LocalizedLongText => $this->mergeLocalized($state, $existing ?? []),
            ArrayFieldKind::IntList => array_values(array_map(intval(...), $state)),
            ArrayFieldKind::StringList => array_values(array_map(strval(...), $state)),
            ArrayFieldKind::IntMap => array_map(intval(...), array_filter($state, static fn (mixed $number): bool => $number !== null && $number !== '')),
            ArrayFieldKind::StringMap => array_map(strval(...), $state),
            ArrayFieldKind::BoolMap => array_map(static fn (mixed $flag): bool => filter_var($flag, FILTER_VALIDATE_BOOLEAN), $state),
            ArrayFieldKind::Structured => $this->structured($key)->fromState($state, $existing ?? []),
            ArrayFieldKind::Json => $state,
        };
    }

    /**
     * One allow / block choice per bot of `config/ai_bots.php`: the bot names are fixed, staff only decide (AI-21).
     */
    private function botRules(string $key, string $label): Fieldset
    {
        $options = [self::BOT_ALLOW => (string) __('settings_form.bot_allow'), self::BOT_DISALLOW => (string) __('settings_form.bot_disallow')];

        return Fieldset::make($label)->contained(false)->schema(array_map(
            static fn (array $bot): Select => Select::make($key.'.'.$bot['name'])->label($bot['name'])->options($options)->required()->selectablePlaceholder(false)->native(false)
                ->helperText($bot['type'] === '' ? null : (string) __('settings_form.bot_line', ['owner' => $bot['owner'], 'purpose' => __('settings_form.bot_types.'.$bot['type'])])),
            array_values($this->bots()),
        ))->columns(2)->columnSpanFull();
    }

    /**
     * @return array<string, array{name: string, owner: string, type: string}> bot name => configuration
     */
    private function bots(): array
    {
        $bots = [];

        foreach (config()->array('ai_bots.bots') as $bot) {
            $bots[(string) $bot['name']] = ['name' => (string) $bot['name'], 'owner' => (string) ($bot['owner'] ?? ''), 'type' => (string) ($bot['type'] ?? '')];
        }

        return $bots;
    }

    private function structured(string $key): StructuredField
    {
        return app(self::STRUCTURED[$key]);
    }

    /**
     * One input per active language. Once any language has a text, every empty one is flagged: it stays empty on that
     * language's pages and is never filled from another language (SET-09, AYR-15).
     *
     * @param  array<mixed>  $current
     */
    private function localized(string $key, string $label, bool $long, array $current): Fieldset
    {
        $anyFilled = array_any($current, static fn (mixed $text): bool => trim((string) $text) !== '');
        $inputs = $this->locales->active()->map(static function ($locale) use ($key, $long, $current, $anyFilled): TextInput|Textarea {
            $input = $long
                ? Textarea::make($key.'.'.$locale->code)->label((string) $locale->name)->rows(2)->columnSpanFull()
                : TextInput::make($key.'.'.$locale->code)->label((string) $locale->name);

            // The announcement bar is one line on a phone and leads only to a page of this site (CJ-03); each box says so itself.
            if ($key === SettingsFieldValidator::ANNOUNCEMENT_KEY) {
                $input->maxLength(SettingsFieldValidator::ANNOUNCEMENT_LENGTH);
            }

            // A search snippet is cut near 160 characters: the box counts them and suggests a text (SEO-11).
            if ($key === SettingsFieldValidator::META_DESCRIPTION_KEY) {
                $recommended = SettingsFieldValidator::META_DESCRIPTION_RECOMMENDED;
                $input->maxLength(SettingsFieldValidator::META_DESCRIPTION_LENGTH)->live(debounce: 400)
                    ->placeholder((string) __('settings_hints.seo.meta_description_suggestion', ['tail' => __('seo.default_description_tail', [], $locale->code)]))
                    ->hint(static fn (?string $state): string => (string) __('settings_hints.seo.meta_description_counter', ['count' => mb_strlen((string) $state), 'recommended' => $recommended]))
                    ->hintColor(static fn (?string $state): string => mb_strlen((string) $state) > $recommended ? 'warning' : 'gray');
            }

            // A template keeps {title} and uses only the documented variables; the form refuses anything else, not only an import (CV-02).
            if ($key === SettingsFieldValidator::TITLE_TEMPLATE_KEY) {
                $input->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! SeoTemplateRules::acceptsLanguages([(string) $value])) {
                        $fail((string) __('settings_rules.title_template', ['variables' => implode(', ', config()->array('seo.title_variables'))]));
                    }
                });
            }

            if (in_array($key, [SettingsFieldValidator::ANNOUNCEMENT_LINK_KEY, SettingsFieldValidator::HEADER_HIGHLIGHT_LINK_KEY], true)) {
                $input->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($key): void {
                    $message = app(SettingsFieldValidator::class)->message($key, [(string) $value]);

                    if ($message !== null) {
                        $fail($message);
                    }
                });
            }

            if ($anyFilled && trim((string) ($current[$locale->code] ?? '')) === '') {
                $input->hint((string) __('settings_rules.missing_language'))->hintColor('warning');
            }

            return $input;
        })->all();

        return Fieldset::make($label)->contained(false)->schema($inputs)->columnSpanFull();
    }

    private function map(string $key, string $label, bool $numeric): KeyValue
    {
        $field = KeyValue::make($key)->label($label)->keyLabel(__('settings_form.map_key'))->valueLabel(__('settings_form.map_value'));

        if (in_array($key, self::FIXED_KEY_MAPS, true)) {
            $field = $field->addable(false)->deletable(false)->editableKeys(false);
        }

        return $numeric
            ? $field->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_array($value) && array_any($value, static fn (mixed $item): bool => filter_var(is_array($item) ? ($item['value'] ?? null) : $item, FILTER_VALIDATE_INT) === false)) {
                    $fail((string) __('settings_form.integer_values'));
                }
            })
            : $field;
    }

    /**
     * Blank values are dropped; values of languages outside the active list stay as stored.
     *
     * @param  array<mixed>  $state
     * @param  array<mixed>  $existing
     * @return array<mixed>
     */
    private function mergeLocalized(array $state, array $existing): array
    {
        $active = $this->locales->codes();
        $kept = array_filter($existing, static fn (mixed $code): bool => ! in_array($code, $active, true), ARRAY_FILTER_USE_KEY);
        $submitted = array_filter(
            array_map(static fn (mixed $text): string => trim((string) $text), $state),
            static fn (string $text): bool => $text !== '',
        );

        return [...$submitted, ...$kept];
    }
}
