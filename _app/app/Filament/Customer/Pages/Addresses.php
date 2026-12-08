<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Enums\CustomerType;
use App\Exceptions\Customers\AddressException;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Filament\Customer\Schemas\PhoneFields;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\User;
use App\Rules\PostalCode;
use App\Rules\TurkishNationalId;
use App\Rules\TurkishTaxNumber;
use App\Services\Customers\AddressBook;
use App\Services\Customers\AddressFormats;
use App\Services\Customers\AddressPlaces;
use App\Services\Identity\NationalId;
use App\Services\Identity\PhoneCountries;
use App\Services\Identity\PhoneDisplay;
use App\Services\Services\ServiceArea;
use App\Settings\RegionSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * The member's address book at /adresler/ (SPT-23). Every query is scoped to the signed-in user and every action checks
 * ownership again inside AddressBook; a modal confirmation is never an authorization.
 */
final class Addresses extends Page implements HasTable
{
    use HasLocalizedSlug;
    use InteractsWithTable;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Profile;

    #[\Override]
    protected static ?int $navigationSort = 20;

    #[\Override]
    protected string $view = 'filament.customer.table-page';

    public static function getNavigationLabel(): string
    {
        return __('customer.addresses.title');
    }

    public function getTitle(): string
    {
        return __('customer.addresses.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => CustomerAddress::query()->where('user_id', Auth::id())->with(['province', 'district'])->orderByDesc('id'))
            ->columns([
                TextColumn::make('label')->label(__('customer.addresses.label_column'))->placeholder('—')->searchable(),
                TextColumn::make('first_name')->label(__('customer.addresses.contact'))->state(static fn (CustomerAddress $record): string => $record->first_name.' '.$record->last_name),
                TextColumn::make('address_line1')->label(__('customer.addresses.address'))->wrap()->extraAttributes(['class' => 'address-cell'])
                    ->state(static fn (CustomerAddress $record): string => $record->address_line1.', '.($record->district !== null ? $record->district->name.' / '.$record->province?->name : trim($record->postal_code.' '.$record->city_text).', '.\Locale::getDisplayRegion('-'.$record->country_code, app()->getLocale())))
                    // MUS-81: an address the installation team reaches says so.
                    ->description(static fn (CustomerAddress $record): ?string => app(ServiceArea::class)->covers($record->province_id, $record->district_id) ? (string) __('customer_identity.address.service_area') : null),
                TextColumn::make('phone')->label(__('customer.addresses.phone'))->formatStateUsing(static fn (?string $state): string => app(PhoneDisplay::class)->format($state)),
                TextColumn::make('national_id')->label(__('customer.addresses.national_id_column'))->placeholder('—')->toggleable(isToggledHiddenByDefault: true)
                    ->state(static fn (CustomerAddress $record): string => NationalId::mask($record->national_id)),
                TextColumn::make('customer_type')->label(__('customer.addresses.type'))->badge()->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(static fn (string $state): string => (string) __('customer.addresses.types.'.$state)),
                TextColumn::make('defaults')->label(__('customer.addresses.defaults'))->badge()->listWithLineBreaks()->color('success')->placeholder('—')
                    ->state(static fn (CustomerAddress $record): array => array_values(array_filter([
                        $record->isDefaultShipping() ? (string) __('customer.addresses.default_shipping') : null,
                        $record->isDefaultBilling() ? (string) __('customer.addresses.default_billing') : null,
                    ]))),
            ])
            ->headerActions([$this->createAction('create')])
            ->recordActions([
                Action::make('edit')
                    ->label(__('customer.addresses.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading(__('customer.addresses.edit'))
                    ->modalSubmitActionLabel(__('customer.profile.save'))
                    ->fillForm(static fn (CustomerAddress $record): array => [
                        ...$record->only(['label', 'customer_type', 'first_name', 'last_name', 'company_name', 'tax_office', 'tax_number', 'country_code', 'province_id', 'district_id', 'neighbourhood_name', 'region_text', 'city_text', 'address_line1', 'address_line2', 'postal_code', 'directions']),
                        'national_id' => NationalId::mask($record->national_id),
                        'phone' => app(PhoneDisplay::class)->forField($record->phone), PhoneFields::COUNTRY => app(PhoneCountries::class)->of($record->phone),
                    ])
                    ->schema($this->formSchema())
                    ->action(fn (array $data, CustomerAddress $record) => $this->persist($data, $record)),
                ActionGroup::make([
                    Action::make('defaultShipping')
                        ->label(__('customer.addresses.make_default_shipping'))
                        ->icon(Heroicon::OutlinedStar)
                        ->visible(static fn (CustomerAddress $record): bool => ! $record->isDefaultShipping())
                        ->action(fn (CustomerAddress $record) => $this->guarded(fn (User $user) => app(AddressBook::class)->setDefault($user, $record, 'shipping'))),
                    Action::make('defaultBilling')
                        ->label(__('customer.addresses.make_default_billing'))
                        ->icon(Heroicon::OutlinedStar)
                        ->visible(static fn (CustomerAddress $record): bool => ! $record->isDefaultBilling())
                        ->action(fn (CustomerAddress $record) => $this->guarded(fn (User $user) => app(AddressBook::class)->setDefault($user, $record, 'billing'))),
                    Action::make('delete')
                        ->label(__('customer.addresses.delete'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (CustomerAddress $record) => $this->guarded(fn (User $user) => app(AddressBook::class)->delete($user, $record))),
                ])->label(__('customer.addresses.more'))->icon(Heroicon::OutlinedEllipsisVertical),
            ])
            ->modelLabel(__('customer_extra.addresses.singular'))->pluralModelLabel(__('customer_extra.addresses.plural'))
            ->emptyStateHeading(__('customer.addresses.empty'))
            ->emptyStateDescription(__('customer_extra.addresses.empty_description'))
            ->emptyStateIcon(Heroicon::OutlinedMapPin)
            ->emptyStateActions([$this->createAction('createFirst')]);
    }

    private function createAction(string $name): Action
    {
        return Action::make($name)
            ->label(__('customer.addresses.create'))
            ->icon(Heroicon::OutlinedPlus)
            ->modalHeading(__('customer.addresses.create'))
            ->modalSubmitActionLabel(__('customer.profile.save'))
            ->schema($this->formSchema())
            ->action(fn (array $data) => $this->persist($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(array $data, ?CustomerAddress $record = null): void
    {
        $data['phone'] = (string) PhoneFields::normalize((string) $data['phone'], $data[PhoneFields::COUNTRY] ?? null);
        unset($data[PhoneFields::COUNTRY]);

        $this->guarded(fn (User $user) => app(AddressBook::class)->save($user, $data, $record));
    }

    /**
     * Runs a write as the signed-in member; an address that is not theirs or a district outside its province changes nothing.
     *
     * @param  Closure(User): mixed  $write
     */
    private function guarded(Closure $write): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        try {
            $write($user);
        } catch (AddressException $exception) {
            // An address that is not the member's own is a 404; a district outside its province is a mistake the member can correct.
            abort_if($exception->reason === 'not_owned', 404);

            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('customer.addresses.saved'))->success()->send();
    }

    /**
     * @return list<Section>
     */
    private function formSchema(): array
    {
        $corporate = static fn (Get $get): bool => $get('customer_type') === CustomerType::Corporate->value;

        return [
            Section::make(__('customer.addresses.contact'))->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('label')->label(__('customer.addresses.label'))->maxLength(64),
                Radio::make('customer_type')->label(__('customer.addresses.type'))->options([CustomerType::Individual->value => __('customer.addresses.types.individual'), CustomerType::Corporate->value => __('customer.addresses.types.corporate')])->default(CustomerType::Individual->value)->required()->live()->inline()->columnSpanFull(),
                TextInput::make('first_name')->label(__('customer.addresses.first_name'))->required()->maxLength(100)->autocomplete('given-name'),
                TextInput::make('last_name')->label(__('customer.addresses.last_name'))->required()->maxLength(100)->autocomplete('family-name'),
                TextInput::make('company_name')->label(__('customer.addresses.company'))->maxLength(200)->visible($corporate)->required($corporate),
                TextInput::make('tax_office')->label(__('customer.addresses.tax_office'))->maxLength(100)->visible($corporate)->required($corporate),
                TextInput::make('tax_number')->label(__('customer.addresses.tax_number'))->inputMode('numeric')->visible($corporate)->required($corporate)->regex('/^[0-9]{10}$/')->rule(new TurkishTaxNumber),
                // Optional for both kinds; stored encrypted (CK-006).
                TextInput::make('national_id')->label(__('customer.addresses.national_id'))->helperText(__('customer.addresses.national_id_hint'))->inputMode('numeric')->maxLength(14)->autocomplete('off')->rule(static fn (?CustomerAddress $record): TurkishNationalId => new TurkishNationalId($record?->national_id === null ? null : NationalId::mask($record->national_id))),
                PhoneFields::country(),
                PhoneFields::number(__('customer.addresses.phone'))->required(),
            ]),
            Section::make(__('customer.addresses.address'))->columns(['default' => 1, 'md' => 2])->schema($this->placeFields()),
        ];
    }

    /**
     * The place of the address, in the shape of the chosen country (MUS-76, MUS-77): province and district lists at home, typed state,
     * city and postal code abroad.
     *
     * @return list<Component>
     */
    private function placeFields(): array
    {
        $formats = app(AddressFormats::class);
        $countries = $formats->countries();
        $country = static fn (Get $get): string => (string) ($get('country_code') ?: app(RegionSettings::class)->default_country);
        $home = static fn (Get $get): bool => app(AddressFormats::class)->isHome($country($get));
        $abroad = static fn (Get $get): bool => ! $home($get);

        return [
            Select::make('country_code')->label(__('customer_identity.address.country'))->options($countries)->required()->selectablePlaceholder(false)->live()
                ->default(app(RegionSettings::class)->default_country)->visible(count($countries) > 1)
                ->afterStateUpdated(static function (Set $set): void {
                    $set('province_id', null);
                    $set('district_id', null);
                }),
            Select::make('province_id')->label(__('customer.addresses.province'))->required($home)->visible($home)->searchable()->live()
                ->options(static fn (): array => app(AddressPlaces::class)->provinces())
                ->getSearchResultsUsing(static fn (string $search): array => app(AddressPlaces::class)->provinces($search))
                ->afterStateUpdated(static fn (Set $set): mixed => $set('district_id', null)),
            Select::make('district_id')->label(__('customer.addresses.district'))->required($home)->visible($home)->searchable()
                ->options(static fn (Get $get): array => app(AddressPlaces::class)->districts((int) $get('province_id')))
                ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AddressPlaces::class)->districts((int) $get('province_id'), $search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => District::query()->whereKey($value)->value('name')),
            TextInput::make('neighbourhood_name')->label(__('customer.addresses.neighbourhood'))->maxLength(150)->visible($home),
            TextInput::make('postal_code')->label(__('customer.addresses.postal_code'))->maxLength(16)->autocomplete('postal-code')->required($abroad)
                ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $country, $home): void {
                    if (! $home($get) && filled($value) && preg_match(app(AddressFormats::class)->postalCodePattern($country($get)), trim((string) $value)) !== 1) {
                        $fail((string) __('customer_identity.address.postal_invalid'));
                    }
                })
                ->rule(static fn (): PostalCode => new PostalCode(app(RegionSettings::class)->default_country), $home),
            TextInput::make('city_text')->label(__('customer_identity.address.city'))->maxLength(100)->autocomplete('address-level2')->required($abroad)->visible($abroad),
            TextInput::make('region_text')->label(__('customer_identity.address.region'))->maxLength(100)->autocomplete('address-level1')->visible($abroad)
                ->required(static fn (Get $get): bool => $abroad($get) && app(AddressFormats::class)->regionRequired($country($get))),
            TextInput::make('address_line1')->label(__('customer.addresses.address_line'))->required()->maxLength(255)->autocomplete('street-address')->columnSpanFull(),
            TextInput::make('address_line2')->label(__('customer.addresses.address_line2'))->maxLength(255)->columnSpanFull(),
            Textarea::make('directions')->label(__('customer.addresses.directions'))->maxLength(500)->columnSpanFull(),
        ];
    }

    protected static function addressKey(): string
    {
        return 'addresses';
    }
}
