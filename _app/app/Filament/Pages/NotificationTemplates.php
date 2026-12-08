<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Exceptions\Messaging\BrokenTemplateException;
use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Resources\TextOverrides\TextOverrideResource;
use App\Filament\Support\NotificationPreviewFields;
use App\Filament\Support\NotificationTemplateActions;
use App\Models\User;
use App\Services\Automations\AutomationRegistry;
use App\Services\Localization\Locales;
use App\Services\Messaging\AdminTestSend;
use App\Services\Messaging\Mail\TemplateRequirements;
use App\Services\Messaging\NotificationTemplates as Catalog;
use App\Services\Messaging\SmsTemplates;
use App\Services\Messaging\TemplateLanguageCoverage;
use App\Services\Messaging\Templates\TemplateStates;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * E-mail templates at /admin/notification-template/ (docs/06-panels/blueprints/admin-notifications.md): kind is fixed in code
 * (BLD-30), previews use invented sample data, a test send goes only to the signed-in admin's own address and is never logged (BLD-28).
 */
final class NotificationTemplates extends Page implements HasTable
{
    use InteractsWithTable;

    private const string TEST_PERMISSION = 'send_test_message';

    #[\Override]
    protected static ?string $slug = 'notification-template';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    #[\Override]
    protected string $view = 'filament.pages.notification-templates';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:NotificationTemplate');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.notifications.templates');
    }

    public function getTitle(): string
    {
        return __('admin.notifications.templates');
    }

    /**
     * The SMS texts and the WhatsApp approval state in one read-only window (blueprint admin-notification-followups §2).
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('editTexts')
                ->label(__('admin.notifications.edit_texts'))
                ->tooltip(__('admin.notifications.edit_texts_help'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->visible(static fn (): bool => TextOverrideResource::canViewAny())
                ->url(static fn (): string => TextOverrideResource::getUrl('index')),
            Action::make('deliverability')
                ->label(__('notification_templates.health.action'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->modalHeading(__('notification_templates.health.title'))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('admin.notifications.close'))
                ->schema([ViewField::make('health')->view('filament.pages.notification-health')->dehydrated(false)]),
            Action::make('channels')
                ->label(__('notification_followups.channels'))
                ->icon(Heroicon::OutlinedDevicePhoneMobile)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('admin.notifications.close'))
                ->schema([
                    Select::make('language')->label(__('admin.notifications.language'))->options(static fn (): array => self::languages())->default(app(Locales::class)->default()->code)->live()->dehydrated(false),
                    ViewField::make('texts')->view('filament.pages.notification-channels')->viewData(static fn (Get $get): array => ['language' => $get('language')])->dehydrated(false),
                ]),
        ];
    }

    /**
     * @return array{sms: list<array{name: string, text: string, length: int}>, whatsapp: list<array{template: string, locale: string, status: string}>}
     */
    public static function channelTexts(string $language): array
    {
        $language = array_key_exists($language, self::languages()) ? $language : app(Locales::class)->default()->code;
        $sms = app(SmsTemplates::class);
        $texts = [];

        foreach (array_keys($sms->all()) as $key) {
            try {
                $texts[$key] = $sms->sample($key, $language);
            } catch (BrokenTemplateException $exception) {
                $texts[$key] = (string) __('notification_followups.broken', ['reason' => $exception->reason]);
            }
        }

        $approvals = DB::table('whatsapp_template_approvals')->orderBy('template_key')->orderBy('locale')->get(['template_key', 'locale', 'status'])
            ->map(static fn (object $row): array => ['template' => self::channelName((string) $row->template_key), 'locale' => self::languages()[(string) $row->locale] ?? (string) $row->locale, 'status' => (string) $row->status])->all();
        $named = [];

        foreach ($texts as $key => $text) {
            $named[] = ['name' => self::channelName($key), 'text' => $text, 'length' => mb_strlen($text)];
        }

        return ['sms' => $named, 'whatsapp' => array_values($approvals)];
    }

    /**
     * The staff name of a text or WhatsApp template.
     */
    private static function channelName(string $key): string
    {
        foreach (['order_ops.preview.channel_names.'.$key, 'mail_templates.'.$key] as $translation) {
            if (trans()->has($translation)) {
                return (string) __($translation);
            }
        }

        return (string) __('order_ops.preview.unnamed');
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(static fn (): array => collect(app(Catalog::class)->all())->map(static fn (array $template, string $key): array => ['key' => $key, 'kind' => $template['kind'], 'internal' => $template['internal'], ...self::languageState($key), 'automation' => self::automationOf($key), 'switchable' => app(Catalog::class)->isSwitchable($key), 'enabled' => app(TemplateStates::class)->isEnabled($key)])->all())
            ->columns([
                TextColumn::make('key')->label(__('admin.notifications.template'))->badge()->formatStateUsing(static fn (string $state): string => trans()->has('mail_templates.'.$state) ? (string) __('mail_templates.'.$state) : $state),
                TextColumn::make('kind')->label(__('admin.notifications.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.notifications.kinds.'.$state)),
                TextColumn::make('languages')->label(__('template_languages.column'))->badge()
                    ->color(static fn (array $record): string => $record['languages_missing'] === [] ? 'success' : 'danger')
                    ->description(static fn (array $record): ?string => $record['languages_missing'] === [] ? null : (string) __('template_languages.missing', ['languages' => implode(', ', array_map(static fn (string $code): string => self::languages()[$code] ?? $code, $record['languages_missing']))])),
                TextColumn::make('enabled')->label(__('notification_templates.state'))->badge()
                    ->formatStateUsing(static fn (bool $state, array $record): string => (string) __($record['switchable'] ? ($state ? 'notification_templates.enabled' : 'notification_templates.disabled') : 'notification_templates.always_on'))
                    ->color(static fn (bool $state, array $record): string => ! $record['switchable'] ? 'gray' : ($state ? 'success' : 'warning')),
                TextColumn::make('internal')->label(__('admin.notifications.audience'))->formatStateUsing(static fn (bool $state): string => (string) __($state ? 'admin.notifications.internal' : 'admin.notifications.customer')),
                TextColumn::make('automation')->label(__('admin.notifications.automation'))->badge()->placeholder('—')
                    ->state(static fn (array $record): ?string => $record['automation'] === null ? null : (string) __($record['automation']['on'] ? 'admin.notifications.automation_on' : 'admin.notifications.automation_off', ['name' => $record['automation']['name']]))
                    ->color(static fn (array $record): string => ($record['automation']['on'] ?? false) ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('sentLog')->label(__('order_ops.preview.log'))->color('gray')
                    ->visible(static fn (): bool => MessageLogResource::canViewAny())
                    ->url(static fn (array $record): string => MessageLogResource::getUrl('index', ['search' => (string) $record['key']])),
                Action::make('preview')
                    ->label(__('admin.notifications.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('admin.notifications.close'))
                    ->schema(static fn (array $record): array => [
                        Select::make('language')->label(__('admin.notifications.language'))->options(static fn (): array => self::languages())->default(app(Locales::class)->default()->code)->live()->dehydrated(false),
                        ...NotificationPreviewFields::controls((string) $record['key']),
                        ...NotificationPreviewFields::make((string) $record['key']),
                        ...NotificationPreviewFields::inbox((string) $record['key']),
                        TextEntry::make('variables')->label(__('notification_followups.variables'))->state(static fn (): string => implode(', ', app(TemplateRequirements::class)->variablesOf((string) $record['key'])) ?: '—'),
                        ViewField::make('html')->view('filament.pages.notification-preview')->dehydrated(false)
                            ->viewData(static fn (Get $get): array => ['key' => $record['key'], 'narrow' => $get('width') === 'narrow', 'html' => NotificationPreviewFields::page((string) $record['key'], $get)['html'] ?? ''])
                            ->visible(static fn (Get $get): bool => NotificationPreviewFields::renders((string) $record['key'], (string) ($get('language') ?: app(Locales::class)->default()->code))),
                    ]),
                NotificationTemplateActions::editText(),
                NotificationTemplateActions::history(),
                NotificationTemplateActions::toggle(),
                Action::make('sendTest')
                    ->label(__('admin.notifications.send_test'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(static fn (): bool => (bool) Auth::user()?->can(self::TEST_PERMISSION))
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.notifications.send_test_help'))
                    ->schema([Select::make('language')->label(__('admin.notifications.language'))->options(static fn (): array => self::languages())->default(app(Locales::class)->default()->code)->required()])
                    ->action(static function (array $data, array $record): void {
                        $admin = Auth::user();
                        abort_unless($admin instanceof User && $admin->can(self::TEST_PERMISSION), 403);

                        try {
                            $address = app(AdminTestSend::class)->send($admin, (string) $record['key'], (string) $data['language']);
                        } catch (Throwable $exception) {
                            report($exception);
                            Notification::make()->title(__('admin.notifications.test_failed'))->danger()->send();

                            return;
                        }

                        Notification::make()->title(__('admin.notifications.test_sent', ['address' => $address]))->success()->send();
                    }),
            ]);
    }

    /**
     * The automation that sends this template and whether it is switched on; null for a template no automation sends.
     *
     * @return array{name: string, on: bool}|null
     */
    private static function automationOf(string $templateKey): ?array
    {
        $registry = app(AutomationRegistry::class);

        foreach ($registry->all() as $key => $automation) {
            if ($automation->templateKey() === $templateKey) {
                return ['name' => (string) __('admin_automation.name.'.$key), 'on' => $registry->isOn($automation)];
            }
        }

        return null;
    }

    /**
     * @return array{languages: string, languages_missing: list<string>}
     */
    private static function languageState(string $key): array
    {
        $coverage = app(TemplateLanguageCoverage::class)->for($key);

        return ['languages' => count($coverage['ready']).'/'.(count($coverage['ready']) + count($coverage['missing'])), 'languages_missing' => $coverage['missing']];
    }

    /**
     * @return array<string, string> code => language name
     */
    public static function languages(): array
    {
        return app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => (string) $locale->name])->all();
    }

    /**
     * HTML of one template in one language for the preview pane.
     */
    public static function previewHtml(string $key, string $language): string
    {
        return app(Catalog::class)->html($key, array_key_exists($language, self::languages()) ? $language : app(Locales::class)->default()->code);
    }
}
