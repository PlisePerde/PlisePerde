<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Authorization\CriticalSettings;
use App\Enums\StaffRole;
use App\Exceptions\InvalidSettingValueException;
use App\Models\User;
use App\Services\Settings\DeveloperCredit;
use App\Services\Settings\SensitiveSettingNotice;
use App\Services\Settings\SettingsCatalog;
use App\Services\Settings\SettingsChangePreview;
use App\Services\Settings\SettingsFormBuilder;
use App\Services\Settings\SettingsPairRules;
use App\Services\Settings\SettingsVersion;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Spatie\LaravelSettings\Settings;
use Throwable;

/**
 * One panel page per settings group, built from the typed settings class (admin-map.md §2.9, SET-02).
 * Saving needs manage_settings_{group}; changing a critical key also needs update_critical_settings (SET-07).
 *
 * @property-read Schema $form
 */
abstract class GroupSettingsPage extends Page
{
    use HasUnsavedDataChangesAlert;

    private const string UPDATE_CRITICAL_PERMISSION = 'update_critical_settings';

    private const string MANAGE_PERMISSION_PREFIX = 'manage_settings_';

    public bool $changeConfirmed = false;

    /** @var array<string, array<string, mixed>>|null */
    public ?array $data = [];

    /** @var array<string, string> group => stored fingerprint at the time the form was filled (AYR-14) */
    #[Locked]
    public array $versions = [];

    /**
     * The main settings group of this page.
     */
    abstract protected static function group(): string;

    /**
     * Groups shown as tabs; extra groups without a page of their own are listed here (Q-31 interim placement).
     *
     * @return list<string>
     */
    protected static function groups(): array
    {
        return [static::group()];
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.pages.'.static::group());
    }

    public function getTitle(): string
    {
        return __('admin.settings.pages.'.static::group());
    }

    public static function canAccess(): bool
    {
        return static::editableGroups() !== [];
    }

    public function mount(): void
    {
        $state = [];

        foreach (static::editableGroups() as $group) {
            $state[$group] = app(SettingsFormBuilder::class)->state($this->settingsClass($group));
        }

        $this->form->fill($state);
        $this->rememberVersions();
    }

    /** Only a page that holds several groups needs tabs; one group is its sections alone. The tabs draw no box: their cards are the boxes (ADR-0821). */
    public function form(Schema $schema): Schema
    {
        $builder = app(SettingsFormBuilder::class);
        $groups = static::editableGroups();

        $components = count($groups) === 1
            ? $builder->sections($this->settingsClass($groups[0]))
            : [Tabs::make('groups')->persistTabInQueryString()->scrollable(false)->contained(false)->tabs(array_map(
                fn (string $group): Tab => Tab::make(__('admin.settings.pages.'.$group))->id('settings-'.$group)->schema($builder->sections($this->settingsClass($group))),
                $groups,
            ))];

        return $schema->components($components)->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->settingsForm()]);
    }

    /** The Filament form element around the settings schema; submitting it (Enter) goes through the same confirmation as the button. */
    protected function settingsForm(): Form
    {
        return Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('submit');
    }

    public function submit(): void
    {
        if ($this->hasCriticalSettings()) {
            $this->mountAction('save');

            return;
        }

        $this->save();
    }

    public function save(): void
    {
        if (! $this->changeConfirmed && $this->separateConfirmation() !== null) {
            $this->askFirst('confirmChange');

            return;
        }

        // Read before the write: afterwards the old values are gone.
        $notice = $this->noticeLines();
        $stored = $this->persist();
        $this->changeConfirmed = false;

        if ($stored) {
            app(SensitiveSettingNotice::class)->send(static::group(), $notice, Auth::user());
            $this->afterSaved();
        }
    }

    public function confirmChangeAction(): Action
    {
        return Action::make('confirmChange')
            ->requiresConfirmation()
            ->modalHeading(__('settings_flow.confirm_change_heading'))
            ->modalDescription(fn (): string => (string) $this->separateConfirmation())
            ->modalSubmitActionLabel(__('settings_flow.confirm_change'))
            ->color('warning')
            ->action(function (): void {
                abort_unless(static::canAccess(), 403);
                $this->changeConfirmed = true;
                $this->save();
            });
    }

    /**
     * Opens a confirmation of its own. When the save came from a button whose action is still open, that one is replaced:
     * a window mounted inside it would be closed together with it.
     */
    protected function askFirst(string $action): void
    {
        if ($this->mountedActions === []) {
            $this->mountAction($action);

            return;
        }

        $this->replaceMountedAction($action);
    }

    /**
     * What has to be agreed to on its own before this change is stored; null when nothing has.
     */
    protected function separateConfirmation(): ?string
    {
        return null;
    }

    /**
     * What the other super administrators are told once the change is stored.
     *
     * @return list<string>
     */
    protected function noticeLines(): array
    {
        return [];
    }

    /**
     * The names of one group whose typed value differs from the stored one; empty while a value is only half typed.
     *
     * @return list<string>
     */
    protected function typedChanges(string $group): array
    {
        if (! in_array($group, static::editableGroups(), true)) {
            return [];
        }

        try {
            return app(SettingsFormBuilder::class)->changedNames($this->settingsClass($group), (array) ($this->data[$group] ?? []));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * A business rule a group adds on top of the field rules: why this change may not be stored; null when it may.
     *
     * @param  list<string>  $changed  the property names whose value changes
     * @param  array<string, mixed>  $submitted
     */
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        return null;
    }

    /**
     * Where the thing a refusal names can be put right.
     *
     * @return list<Action>
     */
    protected function refusalActions(string $group): array
    {
        return [];
    }

    /**
     * Runs only after a save that was really stored; a refused save (critical key without permission) never reaches it.
     */
    protected function afterSaved(): void {}

    private function persist(): bool
    {
        $values = $this->validatedState();
        $builder = app(SettingsFormBuilder::class);
        $user = Auth::user();

        foreach (static::editableGroups() as $group) {
            app(DeveloperCredit::class)->auditAttempt($group, (array) ($this->data[$group] ?? []), $user instanceof User ? $user : null);
        }

        $changes = [];

        if ($this->changedElsewhere()) {
            Notification::make()->danger()->persistent()->title(__('settings_flow.stale'))->send();

            return false;
        }

        foreach (static::editableGroups() as $group) {
            $class = $this->settingsClass($group);
            $submitted = $values[$group] ?? [];
            $encrypted = $class::encrypted();

            $critical = array_filter(
                $builder->changedNames($class, $submitted),
                static fn (string $name): bool => CriticalSettings::isCritical($group, $name, $encrypted),
            );

            // PER-07, ROL-08: payment provider credentials belong to the super admin alone, whatever else the role may change.
            $providerSecrets = array_filter($critical, static fn (string $name): bool => CriticalSettings::isSuperAdminOnly($group, $name, $encrypted));

            if (($critical !== [] && ! $user?->can(self::UPDATE_CRITICAL_PERMISSION)) || ($providerSecrets !== [] && (! $user instanceof User || ! $user->hasRole(StaffRole::SuperAdmin->value)))) {
                Notification::make()->danger()->title(__('admin.settings.critical_denied'))->send();

                return false;
            }

            $refusal = SettingsPairRules::refusal($group, $submitted) ?? $this->refusal($group, $builder->changedNames($class, $submitted), $submitted);

            if ($refusal !== null) {
                Notification::make()->danger()->title($refusal)->actions($this->refusalActions($group))->send();

                return false;
            }

            $changes[] = [$class, $submitted];
        }

        try {
            // All or nothing: a denied critical change in a later tab must not leave the earlier tabs half saved.
            $builder->applyAll($changes);
        } catch (InvalidSettingValueException $exception) {
            // The refused instances still hold the rejected values; drop them so nothing later reads or saves them.
            foreach ($changes as [$class]) {
                app()->forgetInstance($class);
            }

            Notification::make()->danger()->title(__('settings_flow.refused', ['fields' => implode(', ', array_map(static fn (string $key): string => (string) __('settings_fields.'.$key), $exception->keys))]))->send();

            return false;
        }

        $this->rememberVersions();
        $this->rememberData();

        Notification::make()->success()->title(__('admin.settings.saved'))->send();

        return true;
    }

    /**
     * The checked form state. A field error found while a confirmation window is open closes that window: Filament keeps a window open
     * on a validation error, and the error belongs to the page form behind it, so it would never be seen (TD-191).
     *
     * @return array<string, mixed>
     */
    private function validatedState(): array
    {
        try {
            return $this->form->getState();
        } catch (ValidationException $exception) {
            $this->unmountAction(cancelParentActions: true);

            throw $exception;
        }
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label(__('admin.settings.save'))
                // A page whose every field is locked for this person (accounting on the integrations) has nothing to save (T2-AFAR-010).
                ->visible(fn (): bool => $this->hasEditableField())
                ->action(fn () => $this->save())
                ->requiresConfirmation($this->hasCriticalSettings())
                ->modalHeading(__('admin.settings.confirm_critical_heading'))
                ->modalSubmitActionLabel(__('settings_flow.confirm_change'))
                ->modalDescription(fn (): string => $this->confirmationDescription()),
        ];
    }

    private function hasEditableField(): bool
    {
        return array_any($this->form->getFlatFields(), static fn (Field $field): bool => ! $field->isDisabled());
    }

    private function confirmationDescription(): string
    {
        return implode(' ', [(string) __('admin.settings.confirm_critical'), ...$this->changePreview()]);
    }

    /**
     * @return list<string>
     */
    private function changePreview(): array
    {
        $submitted = [];

        foreach (static::editableGroups() as $group) {
            $submitted[$this->settingsClass($group)] = (array) ($this->data[$group] ?? []);
        }

        return app(SettingsChangePreview::class)->lines($submitted);
    }

    private function rememberVersions(): void
    {
        foreach (static::editableGroups() as $group) {
            $this->versions[$group] = app(SettingsVersion::class)->of($group);
        }
    }

    private function changedElsewhere(): bool
    {
        return array_any(static::editableGroups(), fn (string $group): bool => ($this->versions[$group] ?? null) !== app(SettingsVersion::class)->of($group));
    }

    private function hasCriticalSettings(): bool
    {
        $builder = app(SettingsFormBuilder::class);

        return array_any(
            static::editableGroups(),
            fn (string $group): bool => CriticalSettings::groupHasCritical(
                $group,
                $builder->propertyNames($this->settingsClass($group)),
                $this->settingsClass($group)::encrypted(),
            ),
        );
    }

    /**
     * Groups of this page the signed-in staff member may edit.
     *
     * @return list<string>
     */
    protected static function editableGroups(): array
    {
        $user = Auth::user();

        return array_values(array_filter(
            static::groups(),
            static fn (string $group): bool => $user?->can(self::MANAGE_PERMISSION_PREFIX.$group) ?? false,
        ));
    }

    /**
     * @return class-string<Settings>
     */
    private function settingsClass(string $group): string
    {
        return app(SettingsCatalog::class)->classesByGroup()[$group];
    }
}
