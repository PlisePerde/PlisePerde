<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Orders\OrderResource;
use App\Services\Localization\Locales;
use App\Services\Messaging\NotificationTemplates;
use App\Services\Messaging\Templates\TemplatePreview;
use App\Settings\MessagingSettings;
use Closure;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Throwable;

/**
 * What stands above the preview of an e-mail template: subject, sender and attachments in the chosen language, or a
 * warning when that language cannot be drawn (BC-01, BC-02).
 */
final class NotificationPreviewFields
{
    /** @var array<string, array{html: string, subject: string, preheader: string}|null> */
    private static array $pages = [];

    /**
     * @return list<mixed>
     */
    public static function make(string $key): array
    {
        $header = static function (Get $get) use ($key): ?array {
            $language = is_string($get('language')) && $get('language') !== '' ? $get('language') : app(Locales::class)->default()->code;

            return once(static function () use ($key, $language): ?array {
                try {
                    return app(NotificationTemplates::class)->header($key, $language);
                } catch (Throwable $exception) {
                    report($exception);

                    return null;
                }
            });
        };

        return [
            Callout::make(__('order_ops.preview.broken'))->description(__('order_ops.preview.broken_hint'))->danger()->visible(static fn (Get $get): bool => $header($get) === null),
            TextEntry::make('subject')->label(__('order_ops.preview.subject'))->visible(static fn (Get $get): bool => $header($get) !== null)->state(static fn (Get $get): ?string => $header($get)['subject'] ?? null),
            TextEntry::make('sender')->label(__('order_ops.preview.sender'))
                ->state(static fn (): string => app(MessagingSettings::class)->mail_from_name.' <'.app(MessagingSettings::class)->mail_from_address.'>'),
            TextEntry::make('attachments')->label(__('order_ops.preview.attachments'))->visible(static fn (Get $get): bool => ($header($get)['attachments'] ?? 0) > 0)->state(static fn (Get $get): ?int => $header($get)['attachments'] ?? null),
        ];
    }

    /**
     * The choices above a preview: width, light or dark colours and, for an order template, a real order instead of the invented one.
     *
     * @return list<mixed>
     */
    public static function controls(string $key): array
    {
        return [
            ToggleButtons::make('width')->label(__('admin.notifications.preview_width'))->options(['wide' => __('admin.notifications.width_wide'), 'narrow' => __('admin.notifications.width_narrow')])->default('wide')->inline()->live()->dehydrated(false),
            ToggleButtons::make('theme')->label(__('notification_templates.preview.theme'))->options(['light' => __('notification_templates.preview.light'), 'dark' => __('notification_templates.preview.dark')])->default('light')->inline()->live()->dehydrated(false),
            Toggle::make('real_order')->label(__('notification_templates.preview.real_order'))->helperText(__('notification_templates.preview.real_order_help'))->live()->dehydrated(false)
                ->visible(static fn (): bool => app(NotificationTemplates::class)->takesOrder($key) && OrderResource::canViewAny()),
        ];
    }

    /**
     * What the mail client lists in the inbox: sender, subject and the hidden first words (the preheader).
     *
     * @return list<mixed>
     */
    public static function inbox(string $key, ?Closure $draft = null): array
    {
        return [
            Section::make(__('notification_templates.preview.inbox'))->compact()->columns(1)->schema([
                TextEntry::make('inbox_sender')->label(__('notification_templates.preview.inbox_sender'))->state(static fn (): string => app(MessagingSettings::class)->mail_from_name),
                TextEntry::make('inbox_subject')->label(__('notification_templates.preview.inbox_subject'))->state(static fn (Get $get): ?string => self::page($key, $get, $draft)['subject'] ?? null),
                TextEntry::make('inbox_preheader')->label(__('notification_templates.preview.inbox_preheader'))->state(static fn (Get $get): ?string => self::page($key, $get, $draft)['preheader'] ?? null)->placeholder('—'),
            ]),
        ];
    }

    /**
     * The drawn mail in a sandboxed frame; null while the language cannot be drawn.
     *
     * @return array{html: string, subject: string, preheader: string}|null
     */
    public static function page(string $key, Get $get, ?Closure $draft = null): ?array
    {
        $language = is_string($get('language')) && $get('language') !== '' ? $get('language') : app(Locales::class)->default()->code;
        $order = $get('real_order') === true && OrderResource::canViewAny() ? app(TemplatePreview::class)->latestOrder() : null;
        $text = $draft instanceof Closure ? (string) $draft($get) : null;
        $memo = md5(json_encode([$key, $language, $get('theme'), $text, $order?->getKey()], JSON_THROW_ON_ERROR));

        if (! array_key_exists($memo, self::$pages)) {
            try {
                self::$pages[$memo] = app(TemplatePreview::class)->render($key, $language, $get('theme') === 'dark', $text, $order);
            } catch (Throwable $exception) {
                report($exception);
                self::$pages[$memo] = null;
            }
        }

        return self::$pages[$memo];
    }

    public static function renders(string $key, string $language): bool
    {
        try {
            app(NotificationTemplates::class)->header($key, $language);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
