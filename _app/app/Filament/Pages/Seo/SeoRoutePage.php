<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use App\Filament\Schemas\SeoSection;
use App\Models\User;
use App\Services\Seo\SeoMetadataStore;
use App\ValueObjects\SeoTarget;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * SEO fields of one fixed route (home page, blog index). Same field group as the content editors, `route_key` target.
 *
 * @property-read Schema $form
 */
abstract class SeoRoutePage extends Page
{
    #[\Override]
    protected string $view = 'filament.pages.seo-route';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /**
     * One of `SeoTarget::ROUTES`.
     */
    abstract protected static function routeKey(): string;

    /**
     * The public address of the fixed page in the shop's main language.
     */
    abstract protected static function siteUrl(): string;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('Update:SeoRoutes');
    }

    public static function getNavigationLabel(): string
    {
        return __('seo_panel.routes.'.static::routeKey());
    }

    public function getTitle(): string
    {
        return __('seo_panel.routes.'.static::routeKey());
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([SeoSection::make(static::routeKey())->collapsed(false), ...static::moreSections()])->statePath('data');
    }

    /**
     * Sections a fixed page shows beside its SEO fields; saved with them as part of `seo.{locale}`.
     *
     * @return list<Section>
     */
    protected static function moreSections(): array
    {
        return [];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        // The SEO fields are never part of dehydrated state, so their rules (length, address) are checked here before the raw values are read.
        $this->form->validate();

        /** @var array<string, mixed> $state */
        $state = $this->form->getRawState();
        app(SeoMetadataStore::class)->save(SeoTarget::route(static::routeKey()), (array) ($state['seo'] ?? []));

        Notification::make()->success()->title(__('seo_panel.routes.saved'))->send();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label(__('seo_panel.routes.save'))->action(fn () => $this->save()),
            Action::make('viewOnSite')->label(__('order_ops.content.view_on_site'))->color('gray')->url(fn (): string => static::siteUrl(), shouldOpenInNewTab: true),
        ];
    }
}
