<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones\RelationManagers;

use App\Exceptions\Regions\ZoneException;
use App\Models\Zone;
use App\Services\Regions\LiveZoneGuard;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Locale;

/**
 * The countries of a zone (BLG-03). A country belongs to at most one zone (BLG-04): countries bound elsewhere are not offered,
 * and the unique key rejects a forged request.
 */
final class CountriesRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'countries';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.regions.countries');
    }

    /**
     * The country's name in the panel language with its code, so a search by name finds it and two look-alike codes are not mixed up.
     */
    private static function countryName(string $code): string
    {
        $name = Locale::getDisplayRegion('-'.$code, app()->getLocale());

        return in_array($name, [false, '', $code], true) ? $code : $name.' ('.$code.')';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('country_code')->label(__('admin.regions.country'))->required()->searchable()
                ->options(static fn (): array => DB::table('countries')->where('is_active', true)->whereNotIn('code', DB::table('zone_countries')->select('country_code'))->orderBy('sort_order')->orderBy('code')->pluck('code')->mapWithKeys(static fn (mixed $code): array => [(string) $code => self::countryName((string) $code)])->all())
                ->unique(table: 'zone_countries', column: 'country_code'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.zone_country.one'))
            ->pluralModelLabel((string) __('model_labels.relation.zone_country.many'))
            ->recordTitleAttribute('country_code')
            ->columns([TextColumn::make('country_code')->label(__('admin.regions.country'))->badge()->sortable()->formatStateUsing(static fn (string $state): string => self::countryName($state))])
            ->defaultSort('country_code')
            ->headerActions([CreateAction::make()])
            ->recordActions([
                DeleteAction::make()->before(function (DeleteAction $action): void {
                    $zone = $this->getOwnerRecord();
                    abort_unless($zone instanceof Zone, 422);

                    try {
                        app(LiveZoneGuard::class)->assertCountryMayLeave($zone);
                    } catch (ZoneException) {
                        Notification::make()->title((string) __('admin.regions.blockers.last_country'))->danger()->send();
                        $action->halt();
                    }
                }),
            ]);
    }
}
