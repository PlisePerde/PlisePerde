<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\PublicationStatus;
use App\Filament\PanelIds;
use App\Models\Page;
use App\Models\Post;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\SlugRegistry;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

/**
 * Preview of the saved text per language, and the live page for what is published (BU-02).
 */
final class ContentPreviewActions
{
    /**
     * @return list<Action|ActionGroup>
     */
    public static function make(): array
    {
        $previews = app(Locales::class)->active()->map(static fn ($locale): Action => Action::make('preview_'.$locale->code)
            ->label((string) $locale->name)
            ->visible(static fn (Page|Post $record): bool => $record->translation($locale->code) instanceof Model && (bool) Auth::user()?->can('view', $record))
            ->url(static fn (Page|Post $record): string => self::signedUrl($record, $locale->code), shouldOpenInNewTab: true))->values()->all();

        return [
            ActionGroup::make($previews)->label(__('order_ops.content.preview'))->button()->color('gray'),
            Action::make('viewOnSite')->label(__('order_ops.content.view_on_site'))->color('gray')
                ->visible(static fn (Page|Post $record): bool => self::liveUrl($record) !== null)
                ->url(static fn (Page|Post $record): ?string => self::liveUrl($record), shouldOpenInNewTab: true),
        ];
    }

    public static function signedUrl(Page|Post $record, string $locale): string
    {
        return URL::temporarySignedRoute('filament.'.PanelIds::ADMIN.'.content.preview', now()->addMinutes(config()->integer('panel_limits.content.preview_minutes')), [
            'type' => match (true) {
                $record instanceof Post => 'post',
                $record->kind === Page::KIND_HOME => 'home',
                default => 'page',
            }, 'publicId' => $record->public_id, 'locale' => $locale,
        ]);
    }

    private static function liveUrl(Page|Post $record): ?string
    {
        $locale = app(Locales::class)->default()->code;
        $slug = app(SlugRegistry::class)->slugOf($record, $locale);

        return $slug !== null && $record->status === PublicationStatus::Published && (bool) $record->translation($locale)?->getAttribute('is_ready') ? app(ContentUrl::class)->path($slug, $locale) : null;
    }
}
