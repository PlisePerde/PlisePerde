<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Services\Routing\AdminPath;
use App\Services\Routing\SiteUrl;
use App\Services\Security\RecommendedSecurityValues;
use App\Services\Settings\SettingsValueDiff;
use App\Settings\SecuritySettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * The security settings, with the admin path flow of routing.md §6.1: the field is validated (AdminPathValidator), the
 * confirmation names the new full address, and after a stored change the browser is sent to it. When the route table cannot
 * be rebuilt the previous path stays (RefreshRoutesOnSecuritySettingsSaved) and the editor is told so.
 */
final class SecuritySettingsPage extends GroupSettingsPage
{
    #[\Override]
    protected static ?string $slug = 'security-settings';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    #[Locked]
    public string $storedAdminPath = '';

    protected static function group(): string
    {
        return 'security';
    }

    #[\Override]
    public function mount(): void
    {
        parent::mount();

        $this->storedAdminPath = app(AdminPath::class)->current();
    }

    #[\Override]
    public function save(): void
    {
        try {
            parent::save();
        } catch (Throwable $exception) {
            if ($this->requestedAdminPath() === null || $exception instanceof ValidationException || $exception instanceof Halt) {
                throw $exception;
            }

            report($exception);
            app()->forgetInstance(SecuritySettings::class);
            Notification::make()->danger()->title(__('settings_security.admin_path_failed'))->persistent()->send();
        }
    }

    /**
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [$this->recommendedValuesAction(), ...parent::getHeaderActions()];
    }

    /**
     * Fills the limits, code rules and session length with the recommended values; nothing is stored until the page is saved.
     */
    private function recommendedValuesAction(): Action
    {
        return Action::make('recommendedValues')
            ->label(__('settings_security.recommended'))
            ->color('gray')
            ->visible(static fn (): bool => self::canAccess())
            ->requiresConfirmation()
            ->modalDescription(__('settings_security.recommended_hint'))
            ->action(function (): void {
                abort_unless(self::canAccess(), 403);

                foreach (app(RecommendedSecurityValues::class)->formState((array) ($this->data['security'] ?? [])) as $name => $value) {
                    $this->data['security'][$name] = $value;
                }

                Notification::make()->success()->title(__('settings_security.recommended_filled'))->send();
            });
    }

    /**
     * Turnstile without its two keys would lock every protected form (CU-04); a key left blank keeps the stored one.
     */
    #[\Override]
    protected function refusal(string $group, array $changed, array $submitted): ?string
    {
        if (! in_array('turnstile_enabled', $changed, true) || ! ($submitted['turnstile_enabled'] ?? false)) {
            return null;
        }

        $stored = app(SecuritySettings::class);
        $has = static fn (string $key): bool => filled($submitted[$key] ?? null) || filled($stored->{$key});

        return $has('turnstile_site_key') && $has('turnstile_secret_key') ? null : (string) __('settings_rules.turnstile_keys');
    }

    #[\Override]
    protected function noticeLines(): array
    {
        return app(SettingsValueDiff::class)->lines(SecuritySettings::class, $this->typedChanges(self::group()), (array) ($this->data[self::group()] ?? []));
    }

    #[\Override]
    protected function afterSaved(): void
    {
        $path = $this->requestedAdminPath();

        if ($path === null) {
            return;
        }

        $this->storedAdminPath = $path;
        // The routes of this request still carry the old path, so the new address is built by hand.
        $this->redirect($this->panelAddress($path).self::$slug.'/');
    }

    /**
     * The admin path typed in the form when it differs from the one the page was opened with; null otherwise.
     */
    private function requestedAdminPath(): ?string
    {
        $path = $this->data['security']['admin_path'] ?? null;

        return is_string($path) && $path !== '' && $path !== $this->storedAdminPath ? $path : null;
    }

    private function panelAddress(string $path): string
    {
        // The host the editor is on: the panel never moves to another domain with its path.
        return SiteUrl::onRequest('/'.rawurlencode($path).'/');
    }
}
