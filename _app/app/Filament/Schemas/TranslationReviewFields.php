<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Localization\Locales;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The review controls of one language tab of a product or category (docs/06-panels/blueprints/admin-translation-review.md):
 * "source changed" notice, the waiting AI draft with its approval, and the publish switch of a non-default language.
 */
final class TranslationReviewFields
{
    /**
     * @return array<int, Component>
     */
    public static function make(string $prefix, string $locale): array
    {
        $hasDraft = static fn (Get $get): bool => filled($get($prefix.'.description_draft'));

        return [
            Hidden::make($prefix.'.source_changed_at')->dehydrated(false),
            TextEntry::make($prefix.'.source_notice')->hiddenLabel()->color('warning')
                ->state(__('admin_locales.review.source_changed'))
                ->visible(static fn (Get $get): bool => filled($get($prefix.'.source_changed_at'))),
            Textarea::make($prefix.'.description_draft')->label(__('admin_locales.review.draft'))->helperText(__('admin_locales.review.draft_help'))->rows(6)->visible($hasDraft),
            Toggle::make($prefix.'.approve_draft')->label(__('admin_locales.review.approve'))->helperText(__('admin_locales.review.approve_help'))->default(false)->visible($hasDraft),
            Toggle::make($prefix.'.is_ready')->label(__('admin_locales.review.ready'))->helperText(__('admin_locales.review.ready_help'))->default(true)
                ->visible(static fn (): bool => $locale !== app(Locales::class)->default()->code),
        ];
    }
}
