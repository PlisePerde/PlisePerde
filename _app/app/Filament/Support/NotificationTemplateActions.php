<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Exceptions\Messaging\InvalidTemplateTextException;
use App\Filament\Pages\NotificationTemplates as Page;
use App\Models\NotificationTemplateVersion;
use App\Models\User;
use App\Services\Localization\Locales;
use App\Services\Messaging\NotificationTemplates as Catalog;
use App\Services\Messaging\Templates\TemplateStates;
use App\Services\Messaging\Templates\TemplateTexts;
use App\Services\Messaging\Templates\TemplateVariables;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * The row actions of the template list that change a template (CK-028): the text staff add, its version history and the on/off switch.
 * Every one checks the permission again when it runs, so a crafted request is refused like a hidden button.
 */
final class NotificationTemplateActions
{
    private const string PERMISSION = 'Update:NotificationTemplate';

    private const string DEFAULT_OPTION = 'default';

    private static function userId(): ?int
    {
        $user = Auth::user();

        return $user instanceof User ? (int) $user->getKey() : null;
    }

    public static function mayChange(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(self::PERMISSION);
    }

    public static function editText(): Action
    {
        return Action::make('editText')
            ->label(__('notification_templates.edit_text'))
            ->icon(Heroicon::OutlinedPencilSquare)->color('gray')
            ->modalHeading(static fn (array $record): string => __('notification_templates.edit_text').': '.self::name($record))
            ->modalDescription(__('notification_templates.edit_text_help'))
            ->modalWidth(Width::SevenExtraLarge)
            ->visible(static fn (array $record): bool => self::mayChange() && app(Catalog::class)->isTextEditable((string) $record['key']))
            ->fillForm(static fn (array $record): array => ['language' => self::defaultLanguage(), 'body' => app(TemplateTexts::class)->active((string) $record['key'], self::defaultLanguage())])
            ->schema(static fn (array $record): array => self::editorSchema((string) $record['key']))
            ->action(static function (array $data, array $record, Action $action): void {
                abort_unless(self::mayChange(), 403);

                try {
                    $version = app(TemplateTexts::class)->save((string) $record['key'], (string) $data['language'], is_string($data['body'] ?? null) ? $data['body'] : null, self::userId());
                } catch (InvalidTemplateTextException $exception) {
                    Notification::make()->title(self::refusal($exception))->danger()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->title($version->body_html === null ? __('notification_templates.restored_default') : __('notification_templates.saved', ['version' => $version->version_no]))->success()->send();
            });
    }

    public static function history(): Action
    {
        return Action::make('versionHistory')
            ->label(__('notification_templates.history'))
            ->icon(Heroicon::OutlinedClock)->color('gray')
            ->modalHeading(static fn (array $record): string => __('notification_templates.history').': '.self::name($record))
            ->modalDescription(__('notification_templates.history_help'))
            ->modalSubmitActionLabel(__('notification_templates.restore'))
            ->visible(static fn (array $record): bool => self::mayChange() && app(Catalog::class)->isTextEditable((string) $record['key']))
            ->fillForm(['language' => self::defaultLanguage(), 'target' => null])
            ->schema(static fn (array $record): array => [
                Select::make('language')->label(__('admin.notifications.language'))->options(static fn (): array => Page::languages())->required()->live()->afterStateUpdated(static fn (Set $set): mixed => $set('target', null))->dehydrated(),
                Select::make('target')->label(__('notification_templates.restore_target'))->required()->live()
                    ->options(static fn (Get $get): array => self::versionOptions((string) $record['key'], (string) $get('language')))
                    ->helperText(static fn (Get $get): ?string => self::versionOptions((string) $record['key'], (string) $get('language')) === [self::DEFAULT_OPTION => (string) __('notification_templates.restore_default_option')] ? (string) __('notification_templates.no_history') : null),
                ViewField::make('target_preview')->view('filament.pages.notification-version-preview')->dehydrated(false)
                    ->viewData(static fn (Get $get): array => ['html' => self::versionBody((string) $record['key'], (string) $get('language'), (string) $get('target'))]),
            ])
            ->action(static function (array $data, array $record, Action $action): void {
                abort_unless(self::mayChange(), 403);
                $key = (string) $record['key'];
                $texts = app(TemplateTexts::class);
                $target = (string) $data['target'];

                try {
                    $version = $target === self::DEFAULT_OPTION
                        ? $texts->save($key, (string) $data['language'], null, self::userId())
                        : $texts->restore(NotificationTemplateVersion::query()->where('template_key', $key)->where('locale', (string) $data['language'])->where('version_no', (int) $target)->firstOrFail(), self::userId());
                } catch (InvalidTemplateTextException $exception) {
                    // An old text can name a variable the template no longer offers or exceed a lowered limit: refuse it like a fresh save.
                    Notification::make()->title(self::refusal($exception))->danger()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->title(__('notification_templates.restored', ['version' => $version->version_no]))->success()->send();
            });
    }

    public static function toggle(): Action
    {
        return Action::make('toggleState')
            ->label(static fn (array $record): string => (string) __($record['enabled'] ? 'notification_templates.switch_off' : 'notification_templates.switch_on'))
            ->icon(static fn (array $record): Heroicon => $record['enabled'] ? Heroicon::OutlinedPause : Heroicon::OutlinedPlay)->color('gray')
            ->visible(static fn (array $record): bool => self::mayChange() && $record['switchable'])
            ->requiresConfirmation()
            ->modalDescription(static fn (array $record): ?string => $record['enabled'] ? (string) __('notification_templates.switch_off_help') : null)
            ->action(static function (array $record, Page $livewire): void {
                abort_unless(self::mayChange(), 403);
                $key = (string) $record['key'];

                try {
                    app(TemplateStates::class)->set($key, ! $record['enabled']);
                } catch (\InvalidArgumentException) {
                    Notification::make()->title(__('notification_templates.switch_refused'))->danger()->send();

                    return;
                }

                // The row was read while the action was found; without a fresh read the badge and the switch stay as they were (T5-v3-003).
                $livewire->flushCachedTableRecords();

                Notification::make()->title(__($record['enabled'] ? 'notification_templates.switched_off' : 'notification_templates.switched_on', ['template' => self::name($record)]))->success()->send();
            });
    }

    /**
     * @return list<mixed>
     */
    private static function editorSchema(string $key): array
    {
        $variables = app(TemplateVariables::class);
        $labels = collect($variables->names($key))->mapWithKeys(static fn (string $name): array => [$name => (string) __('notification_templates.variables.'.$name)])->all();
        $draft = static fn (Get $get): string => (string) $get('body');

        return [
            Select::make('language')->label(__('admin.notifications.language'))->options(static fn (): array => Page::languages())->required()->live()
                ->afterStateUpdated(static fn (Set $set, ?string $state): mixed => $set('body', $state === null ? null : app(TemplateTexts::class)->active($key, $state))),
            Callout::make(__('notification_templates.locked_blocks'))->description(__('notification_templates.locked_blocks_text'))->info(),
            RichEditor::make('body')->label(__('notification_templates.text_body'))->helperText(__('notification_templates.text_hint'))
                ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList', 'blockquote'], ['mergeTags'], ['undo', 'redo']])
                // The row is an array, not a model, so the editor has no attachments to save (it takes no images).
                ->saveRelationshipsUsing(null)
                ->mergeTags($labels)->live(debounce: 600)->columnSpanFull(),
            Callout::make(__('notification_templates.unknown_variables_title'))->danger()
                ->description(static fn (Get $get): string => (string) __('notification_templates.unknown_variables', ['names' => implode(', ', $variables->unknown($draft($get), array_keys($labels)))]))
                ->visible(static fn (Get $get): bool => $variables->unknown($draft($get), array_keys($labels)) !== []),
            ...NotificationPreviewFields::controls($key),
            Callout::make(__('notification_templates.preview.draft_note'))->info(),
            ...NotificationPreviewFields::inbox($key, $draft),
            ViewField::make('frame')->view('filament.pages.notification-preview')->dehydrated(false)
                ->viewData(static fn (Get $get): array => ['key' => $key, 'narrow' => $get('width') === 'narrow', 'html' => NotificationPreviewFields::page($key, $get, $draft)['html'] ?? '']),
        ];
    }

    /**
     * @return array<int|string, string> version number => line, newest first, ending with the return to the default text
     */
    private static function versionOptions(string $key, string $locale): array
    {
        $options = [];

        foreach (app(TemplateTexts::class)->history($key, $locale) as $version) {
            $options[(string) $version->version_no] = __('notification_templates.version_line', [
                'version' => $version->version_no,
                'when' => $version->created_at->setTimezone((string) config('app.timezone'))->format(config()->string('regional.date_time_format')),
                'author' => $version->author->name ?? __('notification_templates.unknown_author'),
            ]).($version->body_html === null ? ' · '.__('notification_templates.default_text') : '');
        }

        return $options + [self::DEFAULT_OPTION => (string) __('notification_templates.restore_default_option')];
    }

    private static function versionBody(string $key, string $locale, string $target): string
    {
        if ($target === '' || $target === self::DEFAULT_OPTION) {
            return '';
        }

        return (string) NotificationTemplateVersion::query()->where('template_key', $key)->where('locale', $locale)->where('version_no', (int) $target)->value('body_html');
    }

    private static function refusal(InvalidTemplateTextException $exception): string
    {
        return match ($exception->reason) {
            'not_editable' => (string) __('notification_templates.not_editable'),
            'too_long' => (string) __('notification_templates.too_long', ['limit' => config()->integer('notification_limits.staff_text_max_length')]),
            default => (string) __('notification_templates.unknown_variables', ['names' => implode(', ', $exception->variables)]),
        };
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private static function name(array $record): string
    {
        $key = (string) $record['key'];

        return trans()->has('mail_templates.'.$key) ? (string) __('mail_templates.'.$key) : $key;
    }

    private static function defaultLanguage(): string
    {
        return app(Locales::class)->default()->code;
    }
}
