<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShortLinks;

use App\Exceptions\Routing\ShortLinkException;
use App\Filament\Resources\ShortLinks\Pages\ManageShortLinks;
use App\Filament\Schemas\FormLayout;
use App\Models\Slug;
use App\Models\User;
use App\Rules\OpensOrRedirects;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Localization\TurkishText;
use App\Services\Routing\CampaignParameters;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\ShortLinks;
use App\Services\Routing\SlugConflicts;
use App\Services\Routing\SlugFormat;
use App\Settings\GeneralSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Short campaign links (docs/06-panels/blueprints/admin-urls.md §2, URL-54): rows of the central slug table with a target. The
 * records have no public id, so they are managed in dialogs and never get an address of their own (URL-11).
 */
final class ShortLinkResource extends Resource
{
    #[\Override]
    protected static ?string $model = Slug::class;

    #[\Override]
    protected static ?string $slug = 'short-link';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('short_link_target');
    }

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('locale')->label(__('admin_urls.short_link.locale'))->required()
                    ->options(static fn (): array => app(Locales::class)->active()->pluck('name', 'code')->all())
                    ->default(static fn (): string => app(Locales::class)->default()->code),
                TextInput::make('slug')->label(__('admin_urls.short_link.slug'))->required()->maxLength(SlugFormat::maxLength())->helperText(__('admin_urls.short_link.slug_help'))
                    ->rule(static fn (Get $get, ?Slug $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $locale = (string) $get('locale');
                        $slug = app(TurkishText::class)->slug((string) $value, $locale);
                        $own = $record instanceof Slug && $record->locale === $locale ? $record : null;

                        if (! SlugFormat::isAllowed($slug)) {
                            $fail((string) __('admin_urls.slug.format', ['max' => SlugFormat::maxLength()]));

                            return;
                        }

                        $refusal = $own?->slug === $slug ? null : app(SlugConflicts::class)->describe($slug, $locale, null, $own);

                        if ($refusal !== null) {
                            $fail($refusal);
                        }
                    }),
                ...array_map(static fn (string $part): TextInput => TextInput::make('utm_'.$part)->label((string) __('order_ops.short_link.utm.'.$part))->dehydrated(false)->maxLength(100)->live(onBlur: true)
                    ->afterStateUpdated(static function (Get $get, Set $set, ?string $state) use ($part): void {
                        $set('short_link_target', CampaignParameters::apply((string) $get('short_link_target'), 'utm_'.$part, (string) $state));
                    }), ['source', 'medium', 'campaign']),
                TextInput::make('short_link_target')->label(__('admin_urls.short_link.target'))->required()->maxLength(2048)->helperText(__('admin_urls.short_link.target_help'))
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (! app(ShortLinks::class)->isSitePath(trim((string) $value))) {
                            $fail((string) __('admin_urls.short_link.bad_target'));
                        }
                    })
                                // The campaign parameters are not part of the address that has to open.
                    ->rule(static fn (?Slug $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        $path = is_string($value) ? self::pathOf(trim($value)) : '';

                        if ($path !== '' && $path !== self::pathOf((string) $record?->short_link_target)) {
                            app(OpensOrRedirects::class)->validate($attribute, $path, $fail);
                        }
                    }),
                DateTimePicker::make('expires_at')->label(__('admin_urls.short_link.expires_at'))->helperText(__('admin_urls.short_link.expires_at_help'))->seconds(false)
                    ->timezone(static fn (): string => app(GeneralSettings::class)->timezone),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')->label(__('admin_urls.short_link.address'))->searchable()->copyable()
                    ->copyableState(static fn (Slug $record): string => app(ContentUrl::class)->absolute($record->slug, $record->locale))
                    ->state(static fn (Slug $record): string => app(ContentUrl::class)->path($record->slug, $record->locale)),
                TextColumn::make('short_link_target')->label(__('admin_urls.short_link.target'))->searchable()->wrap(),
                TextColumn::make('locale')->label(__('admin_urls.short_link.locale'))->badge(),
                TextColumn::make('click_count')->label(__('admin_urls.short_link.clicks'))->numeric()->sortable(),
                TextColumn::make('expires_at')->label(__('admin_urls.short_link.expires_at'))->dateTime()->placeholder('—')->sortable()
                    ->color(static fn (Slug $record): ?string => $record->hasExpired() ? 'danger' : null),
                TextColumn::make('last_clicked_at')->label(__('admin_urls.short_link.last_click'))->dateTime()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                Action::make('tryTarget')->label(__('order_ops.short_link.try'))->color('gray')
                    ->url(static fn (Slug $record): string => (string) $record->short_link_target, shouldOpenInNewTab: true),
                ShortLinkInsights::qr(),
                ShortLinkInsights::clicks(),
                EditAction::make()->using(static fn (Slug $record, array $data): Slug => self::persist($record, $data)),
                DeleteAction::make()
                    // The address and its counter are gone with the record, so both are named before it happens.
                    ->modalDescription(static fn (Slug $record): string => (string) __('order_ops.short_link.delete_effect', ['count' => (int) $record->getAttribute('click_count'), 'last' => $record->getAttribute('last_clicked_at') === null ? '—' : app(ShopClock::class)->panelDateTime((string) $record->getAttribute('last_clicked_at'))]))
                    ->schema([Checkbox::make('keep_address')->label(__('order_ops.short_link.keep_address'))->helperText(__('order_ops.short_link.keep_address_hint'))])
                    ->using(static function (Slug $record, array $data): bool {
                        app(ShortLinks::class)->delete($record, self::actor(), (bool) ($data['keep_address'] ?? false));

                        return true;
                    }),
            ]);
    }

    private static function pathOf(string $target): string
    {
        return substr($target, 0, strcspn($target, '?#'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function persist(?Slug $link, array $data): Slug
    {
        try {
            return app(ShortLinks::class)->save($link, (string) $data['locale'], (string) $data['slug'], (string) $data['short_link_target'], self::actor(), filled($data['expires_at'] ?? null) ? Carbon::parse((string) $data['expires_at']) : null);
        } catch (ShortLinkException $exception) {
            // The rules above catch this first; this is the answer to a conflict that appeared between validation and save.
            throw ValidationException::withMessages(['mountedActions.0.data.'.($exception->field === 'target' ? 'short_link_target' : 'slug') => $exception->getMessage()]);
        }
    }

    private static function actor(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public static function getPages(): array
    {
        return ['index' => ManageShortLinks::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('admin_urls.short_link.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_urls.short_link.title');
    }
}
