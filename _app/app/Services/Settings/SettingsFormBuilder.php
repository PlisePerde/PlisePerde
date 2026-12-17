<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Authorization\CriticalSettings;
use App\Authorization\SettingsGroupEditors;
use App\Enums\StaffRole;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Schemas\WideFields;
use App\Models\User;
use App\Services\Legal\CommercialInfo;
use App\Services\Localization\MoneyFormatter;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use Spatie\LaravelSettings\Settings;

/**
 * Builds the form fields of one settings group from the typed settings class (SET-02); no key is listed twice.
 */
final readonly class SettingsFormBuilder
{
    /** Left blank, these follow the brand: the sender address is the contact e-mail and the sender name the brand name (TD-051). */
    private const array BLANK_FOLLOWS_BRAND = ['messaging.mail_from_address', 'messaging.mail_from_name'];

    private const string MINOR_SUFFIX = '_minor';

    private const string BASIS_POINTS_SUFFIX = '_basis_points';

    /** A setting named after its duration unit (`*_hours`, `*_days` ...) shows that unit after the number. */
    private const string DURATION_UNIT_PATTERN = '/_(seconds|minutes|hours|days|months|years)$/';

    /**
     * Keys with a page and a writer of their own (EInvoiceSettingsWriter merges credentials, drops the token and checks the
     * address). The generic form neither shows nor writes them, so it cannot replace the stored document.
     */
    private const array MANAGED_ELSEWHERE = ['integrations.e_invoice_driver', 'integrations.e_invoice_credentials'];

    /** Kept in the class and the store, but not shown until something reads them: a field that changes nothing misleads (CJ-02). */
    private const array NOT_YET_READ = [
        'appearance.product_card_options', 'appearance.show_low_stock_badge',
        'backup.destination_credentials',
        'shipping.max_package_length_mm', 'shipping.tracking_poll_minutes', 'shipping.carrier_credentials',
    ];

    public function __construct(private SecretMasker $masker, private SettingsArrayFields $arrayFields, private SettingsChoiceFields $choices, private SettingsPickerFields $pickers, private SettingsLocks $locks, private SettingsFieldValidator $validator) {}

    /**
     * @param  class-string<Settings>  $class
     * @return list<Component>
     */
    public function fields(string $class): array
    {
        return array_values($this->fieldsByName($class));
    }

    /**
     * @param  class-string<Settings>  $class
     * @return array<string, Component> property name => field
     */
    private function fieldsByName(string $class): array
    {
        $group = $class::group();
        $settings = app($class);
        $encrypted = $class::encrypted();
        $fields = [];

        foreach ($this->properties($class) as $property) {
            $name = $property->getName();
            $key = $group.'.'.$name;
            $type = $property->getType();

            if (! $type instanceof ReflectionNamedType || in_array($key, self::NOT_YET_READ, true)) {
                continue;
            }

            $label = $this->label($group, $name);

            $required = ! $type->allowsNull() && ! in_array($key, self::BLANK_FOLLOWS_BRAND, true);
            $current = $settings->{$name};

            $fields[$name] = match (true) {
                in_array($name, $encrypted, true) && $this->arrayFields->kind($key) !== ArrayFieldKind::Structured => $this->secret($key, $label, $this->masker->mask($this->stringValue($current)), $type->getName() === 'array'),
                $type->getName() === 'string' && ($picker = $this->choices->component($key, $label, $required, $current)) instanceof Component => $picker,
                $type->getName() === 'bool' => $this->toggle($key, $label),
                $type->getName() === 'int' && str_ends_with($name, self::MINOR_SUFFIX) => $this->money($key, $label, $required),
                $type->getName() === 'int' => $this->pickers->record($key, $label, $required, $current) ?? $this->integerField($key, $label, $required),
                $type->getName() === 'array' => $this->pickers->list($key, $label, $current) ?? $this->arrayFields->component($key, $label, is_array($current) ? $current : []) ?? $this->json($key, $label),
                default => $this->text($key, $name, $label, $required),
            };
        }

        $this->explainFields($group, $fields);
        $this->spanWideFields($fields);

        if (isset($fields['expected_return_at']) && $fields['expected_return_at'] instanceof Field) {
            // A return time that has passed is promised to nobody; the editor is told while typing (CQ-03).
            $fields['expected_return_at']->live(onBlur: true)->hint(static fn (mixed $state): ?string => filled($state) && CarbonImmutable::parse((string) $state, app(GeneralSettings::class)->timezone)->isPast() ? (string) __('settings_form.past_return') : null)->hintColor('warning');
        }
        $this->lockSuperAdminFields($group, $encrypted, $fields);
        $this->lockFieldsOutsideRole($group, $fields);
        $this->lockFields($group, $fields);

        if ($group === 'legal') {
            $this->markMissingCommercialDetails($group, $fields);
        }

        if (isset($fields['archive_password']) && $fields['archive_password'] instanceof TextInput) {
            $fields['archive_password'] = $this->typedTwice($fields['archive_password'], $group.'.archive_password');
        }

        return $fields;
    }

    /**
     * A wide input takes a whole row of its two-column card (ADR-0331); the narrow ones keep sharing a row.
     *
     * @param  array<string, Component>  $fields
     */
    private function spanWideFields(array $fields): void
    {
        foreach ($fields as $field) {
            if (WideFields::is($field)) {
                $field->columnSpanFull();
            }
        }
    }

    /**
     * Fields that only the super admin may change are shown locked to everyone else; a locked field is not saved (ROL-08).
     *
     * @param  array<int, string>  $encrypted
     * @param  array<string, Component>  $fields
     */
    private function lockSuperAdminFields(string $group, array $encrypted, array $fields): void
    {
        $locked = static function (): bool {
            $user = Auth::user();

            return ! $user instanceof User || ! $user->hasRole(StaffRole::SuperAdmin->value);
        };

        foreach ($fields as $name => $field) {
            if ($field instanceof Field && CriticalSettings::isSuperAdminOnly($group, $name, $encrypted)) {
                $field->disabled($locked)->helperText((string) __('admin_roles.payment_credentials_super_admin'));
            }
        }
    }

    /**
     * A field only some of the group's editors may change is shown locked to the others; a locked field is not saved (TD-052, TD-192).
     *
     * @param  array<string, Component>  $fields
     */
    private function lockFieldsOutsideRole(string $group, array $fields): void
    {
        foreach ($fields as $name => $field) {
            $editors = SettingsGroupEditors::fieldEditors($group, $name);

            if ($editors === null || ! $field instanceof Field) {
                continue;
            }

            $roles = array_map(static fn (StaffRole $role): string => $role->value, $editors);
            $field->disabled(static function () use ($roles): bool {
                $user = Auth::user();

                return ! $user instanceof User || ! $user->hasAnyRole($roles);
            })->hint(static fn (): ?string => self::restrictedHint($roles));
        }
    }

    /**
     * @param  list<string>  $roles
     */
    private static function restrictedHint(array $roles): ?string
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole($roles) ? null : (string) __('admin_roles.field_restricted_to_roles');
    }

    /**
     * A locked setting is shown but cannot be typed in, and its value never leaves the form (SettingsLocks).
     *
     * @param  array<string, Component>  $fields
     */
    private function lockFields(string $group, array $fields): void
    {
        foreach ($fields as $name => $field) {
            if ($field instanceof Field && $this->locks->isLocked($group.'.'.$name)) {
                $field->disabled()->dehydrated(false)->hint((string) __('settings_rules.locked_badge'))->hintIcon(Heroicon::OutlinedLockClosed)->helperText((string) __(match (true) {
                    $name === 'dealer_code_previous_prefixes' => 'settings_rules.locked_system_hint',
                    DeveloperCredit::isCredit($group.'.'.$name) => 'settings_rules.locked_developer_hint',
                    default => 'settings_rules.locked_hint',
                }));
            }
        }
    }

    /**
     * Adds the written explanation of a field whose empty value or range is not obvious from its label (`lang/tr/settings_hints.php`).
     *
     * @param  array<string, Component>  $fields
     */
    private function explainFields(string $group, array $fields): void
    {
        $replacements = ['password' => config()->integer('settings_limits.backup.archive_password.min_length'), 'horizon' => config()->integer('appointments.request_horizon_days'), 'session' => config()->integer('session.lifetime'), 'upload' => config()->integer('uploads.default_max_kilobytes'), ...config()->array('appointments.default_slot_minutes')];

        foreach ($fields as $name => $field) {
            $key = 'settings_hints.'.$group.'.'.$name;

            if ($field instanceof Field && Lang::has($key)) {
                $field->helperText((string) __($key, $replacements));
            }
        }
    }

    /**
     * The fields of one group arranged in sections: plain values, texts per language, lists and documents.
     *
     * @param  class-string<Settings>  $class
     * @return list<Section>
     */
    public function sections(string $class): array
    {
        $group = $class::group();
        $fields = $this->fieldsByName($class);
        $layout = SettingsSectionLayout::SECTIONS[$group] ?? null;

        return $layout === null ? $this->sectionsByKind($class, $fields) : $this->sectionsByTopic($group, $layout, $fields);
    }

    /**
     * @param  array<string, list<string>>  $layout
     * @param  array<string, Component>  $fields
     * @return list<Section>
     */
    private function sectionsByTopic(string $group, array $layout, array $fields): array
    {
        $sections = [];

        foreach ($layout as $topic => $names) {
            $members = array_values(array_intersect_key(array_replace(array_flip($names), $fields), array_flip($names)));
            $members = array_values(array_filter($members, static fn (mixed $field): bool => $field instanceof Component));
            $fields = array_diff_key($fields, array_flip($names));

            if ($members !== []) {
                $sections[] = $this->section((string) __('settings_form.layout.'.$group.'.'.$topic), $members);
            }
        }

        if ($fields !== []) {
            $sections[] = $this->section((string) __('settings_form.layout.'.SettingsSectionLayout::REST), array_values($fields));
        }

        return $sections;
    }

    /**
     * @param  class-string<Settings>  $class
     * @param  array<string, Component>  $fields
     * @return list<Section>
     */
    private function sectionsByKind(string $class, array $fields): array
    {
        $buckets = ['values' => [], 'texts' => [], 'lists' => [], 'records' => []];
        $group = $class::group();

        foreach ($fields as $name => $field) {
            $bucket = match ($this->arrayFields->kind($group.'.'.$name)) {
                ArrayFieldKind::LocalizedText, ArrayFieldKind::LocalizedLongText => 'texts',
                ArrayFieldKind::Structured => 'records',
                ArrayFieldKind::Json => $this->isArrayProperty($class, $name) ? 'lists' : 'values',
                default => 'lists',
            };
            $buckets[$bucket][] = $field;
        }

        $sections = [];

        foreach ($buckets as $name => $members) {
            if ($members !== []) {
                $sections[] = $this->section((string) __('settings_form.sections.'.$name), $members);
            }
        }

        return $sections;
    }

    /**
     * A card that holds one group named like the card shows the name once: the group's own heading would repeat it (ADR-0821).
     *
     * @param  list<Component>  $fields
     */
    private function section(string $heading, array $fields): Section
    {
        if (count($fields) === 1 && $fields[0] instanceof Fieldset && $fields[0]->getLabel() === $heading) {
            $fields[0]->hiddenLabel();
        }

        return Section::make($heading)->schema($fields)->columns(['default' => 1, 'md' => 2]);
    }

    /**
     * The required commercial details that are still empty or wrongly written are flagged on their own box (TCB-01…TCB-05).
     *
     * @param  array<string, Component>  $fields
     */
    private function markMissingCommercialDetails(string $group, array $fields): void
    {
        foreach ($fields as $name => $field) {
            if ($field instanceof Field) {
                $key = $group.'.'.$name;
                $missing = static fn (): bool => in_array($key, app(CommercialInfo::class)->problems(), true);
                $field->hint(static fn (): ?string => $missing() ? (string) __('settings_form.missing_detail') : null)->hintColor('danger');
            }
        }
    }

    /**
     * @param  class-string<Settings>  $class
     * @return array<string, mixed> property name => value ready for the form (secrets stay empty)
     */
    public function state(string $class): array
    {
        $settings = app($class);
        $group = $class::group();
        $encrypted = $class::encrypted();
        $state = [];

        foreach ($this->properties($class) as $property) {
            $name = $property->getName();
            $value = $settings->{$name};

            $structured = $this->arrayFields->kind($group.'.'.$name) === ArrayFieldKind::Structured;

            $state[$name] = match (true) {
                in_array($name, $encrypted, true) && ! $structured => null,
                is_array($value) => $this->arrayFields->toState($group.'.'.$name, $value),
                // A never-saved structured value shows the field's own defaults: a bare null turns every switch off and an untouched save stores that (T2-AFAR-009).
                $structured && $value === null => $this->arrayFields->toState($group.'.'.$name, []),
                default => $value,
            };
        }

        return $state;
    }

    /**
     * All or nothing: a refused value in a later group must not leave the earlier groups half saved.
     *
     * @param  list<array{class-string<Settings>, array<string, mixed>}>  $changes  settings class and submitted values
     */
    public function applyAll(array $changes): void
    {
        DB::transaction(function () use ($changes): void {
            foreach ($changes as [$class, $submitted]) {
                $this->apply($class, $submitted);
            }
        });
    }

    /**
     * Applies submitted values; blank secrets keep the stored value, blank optional values become null.
     *
     * @param  class-string<Settings>  $class
     * @param  array<string, mixed>  $values
     * @return list<string> names of the properties that were written
     */
    public function apply(string $class, array $values): array
    {
        $settings = app($class);
        $encrypted = $class::encrypted();
        $written = [];

        foreach ($this->properties($class) as $property) {
            $name = $property->getName();

            if (! array_key_exists($name, $values) || $this->locks->isLocked($class::group().'.'.$name)) {
                continue;
            }

            $value = $values[$name];
            $type = $property->getType();

            if (in_array($name, $encrypted, true) && ($value === null || $value === '')) {
                continue;
            }

            if ($type instanceof ReflectionNamedType) {
                $value = $this->cast($type, $value, $class::group().'.'.$name, $settings->{$name});
            }

            $settings->{$name} = $value;
            $written[] = $name;
        }

        $settings->save();

        return $written;
    }

    private function keyOrderFree(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map($this->keyOrderFree(...), $value);
    }

    /**
     * Names of the properties whose submitted value differs from the stored one (a non-blank secret always counts).
     *
     * @param  class-string<Settings>  $class
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public function changedNames(string $class, array $values): array
    {
        $settings = app($class);
        $encrypted = $class::encrypted();
        $changed = [];

        foreach ($this->properties($class) as $property) {
            $name = $property->getName();

            if (! array_key_exists($name, $values) || $this->locks->isLocked($class::group().'.'.$name)) {
                continue;
            }

            $value = $values[$name];

            if (in_array($name, $encrypted, true) && ($this->arrayFields->kind($class::group().'.'.$name) !== ArrayFieldKind::Structured || ! is_array($value))) {
                if ($value !== null && $value !== '') {
                    $changed[] = $name;
                }

                continue;
            }

            $type = $property->getType();

            if ($type instanceof ReflectionNamedType) {
                $value = $this->cast($type, $value, $class::group().'.'.$name, $settings->{$name});
            }

            // MySQL returns the keys of a stored JSON object in its own order; only the order of list entries means something.
            if ($this->keyOrderFree($value) !== $this->keyOrderFree($settings->{$name})) {
                $changed[] = $name;
            }
        }

        return $changed;
    }

    /**
     * @param  class-string<Settings>  $class
     * @return list<string>
     */
    public function propertyNames(string $class): array
    {
        return array_map(static fn (ReflectionProperty $property): string => $property->getName(), $this->properties($class));
    }

    /**
     * @param  class-string<Settings>  $class
     * @return list<ReflectionProperty>
     */
    private function properties(string $class): array
    {
        $group = $class::group();

        return array_values(array_filter(
            new ReflectionClass($class)->getProperties(ReflectionProperty::IS_PUBLIC),
            static fn (ReflectionProperty $property): bool => ! $property->isStatic() && ! in_array($group.'.'.$property->getName(), self::MANAGED_ELSEWHERE, true),
        ));
    }

    /**
     * @param  class-string<Settings>  $class
     */
    private function isArrayProperty(string $class, string $name): bool
    {
        $type = new ReflectionProperty($class, $name)->getType();

        return $type instanceof ReflectionNamedType && $type->getName() === 'array';
    }

    private function cast(ReflectionNamedType $type, mixed $value, string $key, mixed $stored): mixed
    {
        if (($value === null || $value === '') && $type->allowsNull()) {
            return null;
        }

        if ($type->getName() === 'array' && ! is_string($value) && $this->arrayFields->kind($key) !== ArrayFieldKind::Json) {
            $converted = $this->arrayFields->fromState($key, $value, is_array($stored) ? $stored : null);

            return $converted === [] && $type->allowsNull() ? null : $converted;
        }

        if (is_a($type->getName(), BackedEnum::class, true)) {
            $enum = $type->getName();

            return $value instanceof BackedEnum ? $value : $enum::from($value);
        }

        return match ($type->getName()) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            'array' => is_string($value) ? $this->decodeArray($value) : (array) $value,
            default => (string) $value,
        };
    }

    /**
     * A malformed document is refused, never turned into an empty list: that would wipe the stored credentials (S5-076).
     *
     * @return array<mixed>
     *
     * @throws InvalidArgumentException
     */
    private function decodeArray(string $value): array
    {
        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('The value is not a valid JSON document.');
        }

        return $decoded;
    }

    private function label(string $group, string $name): string
    {
        $key = 'settings_fields.'.$group.'.'.$name;
        $translated = __($key);

        return $translated === $key ? Str::headline($name) : $translated;
    }

    private function integerField(string $key, string $label, bool $required): TextInput
    {
        [$minimum, $maximum] = $this->validator->range($key);
        $field = TextInput::make($key)->label($label)->integer()->required($required)->minValue($minimum);

        $field = $maximum === null ? $field : $field->maxValue($maximum);

        if (preg_match(self::DURATION_UNIT_PATTERN, $key, $unit) === 1) {
            $field->suffix((string) __('units.'.$unit[1]));
        }

        return str_ends_with($key, self::BASIS_POINTS_SUFFIX) ? $this->percentHint($field) : $field;
    }

    /**
     * Basis points are easy to mistake for percent, so the field says what the typed number means while it is typed.
     */
    private function percentHint(TextInput $field): TextInput
    {
        return $field->live(onBlur: true)->hint(static fn (mixed $state): ?string => is_numeric($state)
            ? (string) __('settings_form.equals_percent', ['percent' => Number::format((int) $state / 100, maxPrecision: 2, locale: app()->getLocale())])
            : null);
    }

    /**
     * Kuruş settings are typed as an amount in lira ("12,50"); the bounds of config/settings_limits.php stay in kuruş.
     */
    private function money(string $key, string $label, bool $required): TextInput
    {
        $field = ($required ? MinorUnitInput::make($key) : MinorUnitInput::makeNullable($key))->label($label)->required($required)->suffix(app(MoneyFormatter::class)->unitSymbol(app(BaseCurrency::class)->code(), app()->getLocale()));
        $minimum = config('settings_limits.'.$key.'.min');
        $maximum = config('settings_limits.'.$key.'.max');

        return $field->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($minimum, $maximum): void {
            $minor = MinorUnitInput::parseSigned((string) $value);

            if ((is_int($minimum) && $minor < $minimum) || (is_int($maximum) && $minor > $maximum)) {
                $fail((string) __('settings_form.money_out_of_range', ['min' => MinorUnitInput::format(is_int($minimum) ? $minimum : 0), 'max' => is_int($maximum) ? MinorUnitInput::format($maximum) : '∞']));
            }
        });
    }

    /**
     * A new password that cannot be recovered is asked for twice and has to be long enough (CK-02); blank still keeps the old one.
     */
    private function typedTwice(TextInput $field, string $key): Group
    {
        return Group::make([
            $field->minLength(config()->integer('settings_limits.'.$key.'.min_length'))->confirmed(),
            TextInput::make($key.'_confirmation')->label((string) __('settings_form.repeat_password'))->password()->revealable()->autocomplete('new-password')->dehydrated(false),
        ]);
    }

    private function secret(string $key, string $label, ?string $mask, bool $json = false): TextInput
    {
        return TextInput::make($key)
            ->rule('json', $json)
            ->label($label)
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->placeholder($mask ?? '')
            ->helperText(__('admin.settings.secret_hint'));
    }

    private function toggle(string $key, string $label): Toggle
    {
        $toggle = Toggle::make($key)->label($label);

        if ($key !== SettingsFieldValidator::SVG_UPLOAD_KEY) {
            return $toggle;
        }

        return $toggle
            ->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('settings_security.svg_locked')));
    }

    private function json(string $key, string $label): Textarea
    {
        return Textarea::make($key)
            ->label($label)
            ->rows(4)
            ->rule('json')
            ->helperText(__('admin.settings.json_hint'));
    }

    private function text(string $key, string $name, string $label, bool $required): TextInput
    {
        $input = TextInput::make($key)->label($label)->required($required);

        if ($this->validator->hasFormatRule($key)) {
            $input->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($key): void {
                $message = app(SettingsFieldValidator::class)->message($key, $value);

                if ($message !== null) {
                    $fail($message);
                }
            });
        }

        return match (true) {
            $key === SettingsFieldValidator::ADMIN_PATH_KEY => $input->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('settings_security.admin_path_refused'))),
            $key === SettingsFieldValidator::SITE_URL_KEY => $input->url()->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('settings_security.site_url_https'))),
            $key === 'legal.tax_number' => $input->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('admin.settings.invalid_tax_number', ['company' => CommercialInfo::TAX_NUMBER_COMPANY, 'person' => CommercialInfo::TAX_NUMBER_PERSON]))),
            $key === 'legal.mersis_number' => $input->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('admin.settings.invalid_mersis', ['digits' => CommercialInfo::MERSIS_LENGTH]))),
            $key === 'general.dealer_code_prefix' => $input->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('customer_identity.dealer_prefix_invalid'))),
            $key === 'legal.kep_address' => $input->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('admin.settings.invalid_kep'))),
            $key === 'orders.number_prefix' => $input->maxLength(OrderNumberFormat::PREFIX_MAX_LENGTH)
                ->rule(static fn (): \Closure => static fn (string $attribute, mixed $value, \Closure $fail) => app(SettingsFieldValidator::class)->isValid($key, $value) ?: $fail((string) __('order_number.invalid_prefix', ['min' => OrderNumberFormat::PREFIX_MIN_LENGTH, 'max' => OrderNumberFormat::PREFIX_MAX_LENGTH])))
                ->dehydrateStateUsing(static fn (?string $state): string => Str::upper(trim((string) $state))),
            str_contains($name, 'email'), $name === 'mail_from_address' => $input->email(),
            str_ends_with($name, '_panel_url') => $input->url()->suffixAction(static fn (?string $state): Action => Action::make('open_'.$name)->icon(Heroicon::OutlinedArrowTopRightOnSquare)->label((string) __('admin.settings.open_link'))->url(filled($state) ? $state : null, shouldOpenInNewTab: true)->visible(filled($state))),
            str_ends_with($name, '_url') => $input->url(),
            default => $input,
        };
    }

    private function stringValue(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
