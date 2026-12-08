<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects;

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Filament\Schemas\FormLayout;
use App\Models\Redirect;
use App\Rules\OpensOrRedirects;
use App\Rules\SitePath;
use App\Services\Routing\AdminPath;
use App\Services\Routing\LiveAddresses;
use App\Services\Routing\RedirectManager;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 301 / 302 / 410 records (docs/06-panels/blueprints/admin-redirect.md, SEO-43…45). Paths are site-relative and canonical:
 * they start with "/", carry no query or fragment, and a page path ends with "/". The admin path can never be a source, and a
 * target must not lead back to the source (a redirect loop).
 */
final class RedirectResource extends Resource
{
    #[\Override]
    protected static ?string $model = Redirect::class;

    #[\Override]
    protected static ?string $slug = 'redirect';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('source_path')->label(__('admin.redirects.source'))->required()->maxLength(512)->rule(new SitePath)->unique(ignoreRecord: true)
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        $admin = '/'.trim(app(AdminPath::class)->current(), '/');

                        if (is_string($value) && ($value === $admin || str_starts_with($value, $admin.'/'))) {
                            $fail((string) __('admin.redirects.not_admin'));
                        }
                    })
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        // A live page answers before any redirect is read, so a redirect from it would never be followed (SEO-43).
                        if (is_string($value) && app(LiveAddresses::class)->isContent($value)) {
                            $fail((string) __('admin_urls.redirect.live_source'));
                        }
                    }),
                TextInput::make('target_path')->label(__('admin.redirects.target'))->maxLength(512)->rule(new SitePath)
                    ->rule(static fn (?Redirect $record): OpensOrRedirects => new OpensOrRedirects($record?->target_path))
                    ->visible(static fn (Get $get): bool => (int) $get('status_code') !== 410)->required(static fn (Get $get): bool => (int) $get('status_code') !== 410)->dehydratedWhenHidden(false)
                    ->different('source_path')
                    ->rule(static fn (Get $get, ?Redirect $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        if (is_string($value) && app(RedirectManager::class)->wouldLoop((string) $get('source_path'), $value, $record)) {
                            $fail((string) __('admin.redirects.loop'));
                        }
                    }),
                Select::make('status_code')->label(__('admin.redirects.status'))->required()->live()->default(301)->options([301 => '301 — '.__('admin.redirects.codes.301'), 302 => '302 — '.__('admin.redirects.codes.302'), 410 => '410 — '.__('admin.redirects.codes.410')]),
                Select::make('locale')->label(__('admin.redirects.locale'))->options(static fn (): array => DB::table('locales')->where('is_active', true)->orderBy('sort_order')->pluck('code', 'code')->all())->placeholder(__('admin.redirects.all_locales'))->helperText(__('order_ops.links.locale_info')),
                DateTimePicker::make('expires_at')->label(__('admin.redirects.expires')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_path')->label(__('admin.redirects.source'))->searchable(),
                TextColumn::make('status_code')->label(__('admin.redirects.status'))->badge(),
                TextColumn::make('target_path')->label(__('admin.redirects.target'))->placeholder('—')->searchable(),
                TextColumn::make('expires_at')->label(__('admin.redirects.expires'))->dateTime()->placeholder('—')
                    ->description(static fn (Redirect $record): ?string => self::isExpired($record) ? (string) __('order_ops.links.expired') : null)
                    ->color(static fn (Redirect $record): ?string => self::isExpired($record) ? 'danger' : null),
                TextColumn::make('hit_count')->label(__('admin.redirects.hits'))->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label(__('admin.redirects.last_hit'))->dateTime()->placeholder('—'),
                TextColumn::make('reason')->label(__('admin.redirects.reason'))->formatStateUsing(static fn (string $state): string => (string) __('admin.redirects.reasons.'.$state)),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status_code')->label(__('admin.redirects.status'))->options([301 => '301', 302 => '302', 410 => '410']),
                SelectFilter::make('reason')->label(__('admin.redirects.reason'))->options(static fn (): array => (array) __('admin.redirects.reasons')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()
                // Visitors may still be following this address, so the window says how many did and where the record came from.
                ->modalDescription(static fn (Redirect $record): string => trim(__('small_hints.redirect_delete', ['count' => (int) $record->getAttribute('hit_count'), 'reason' => __('admin.redirects.reasons.'.$record->getAttribute('reason'))])
                    .' '.($record->getAttribute('reason') === 'manual' ? '' : __('small_hints.redirect_automatic'))))]);
    }

    private static function isExpired(Redirect $record): bool
    {
        $expires = $record->getAttribute('expires_at');

        return $expires !== null && Carbon::parse((string) $expires)->isPast();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
            'create' => CreateRedirect::route('/create'),
            'edit' => EditRedirect::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.redirect');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.redirects.title');
    }
}
