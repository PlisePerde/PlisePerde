<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\MaterialUnit;
use App\Enums\ProductType;
use App\Enums\VariantStatus;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\Material;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\VariantStatusRule;
use App\Services\Identity\CodeKey;
use App\Services\Pricing\PriceEntry;
use App\Services\Regions\BaseCurrency;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Stock-price units. For made-to-measure and sample products a variant is a fabric-colour value (KAT-20, Q-70). The price column is
 * invisible without view_prices and read-only without edit_prices (ROL-02).
 */
final class VariantsRelationManager extends RelationManager
{
    private const string DEFAULT_SIGNATURE = 'default';

    private const array PACKAGE_COLUMNS = ['package_length_mm', 'package_width_mm', 'package_height_mm', 'weight_g'];

    #[\Override]
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.catalog.variants');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sku_key')
                ->label(__('admin.catalog.sku'))
                ->helperText(static fn (?ProductVariant $record): ?string => $record instanceof ProductVariant ? (string) __('admin.catalog.sku_change_hint') : null)
                ->required()
                ->maxLength(64)
                ->regex(CodeKey::SKU_PATTERN)
                ->unique(ignoreRecord: true)
                ->rule(fn (Get $get, ?ProductVariant $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                    if ($record instanceof ProductVariant) {
                        return;
                    }

                    if ($this->signatureTaken($this->signatureFor($get('fabric_option_id')))) {
                        $fail(__('product_form.variant_signature_taken'));
                    }
                })
                ->disabled(static fn (?ProductVariant $record): bool => $record instanceof ProductVariant)
                ->dehydrated(static fn (?ProductVariant $record): bool => ! $record instanceof ProductVariant),
            Select::make('fabric_option_id')
                ->label(__('admin.catalog.options'))
                ->options(fn (): array => $this->fabricOptions())
                ->visible(fn (): bool => $this->variantsAreFabrics())
                ->required(fn (): bool => $this->variantsAreFabrics())
                ->disabled(static fn (?ProductVariant $record): bool => $record instanceof ProductVariant)
                ->dehydrated(static fn (?ProductVariant $record): bool => ! $record instanceof ProductVariant),
            TextInput::make('gtin')->label(__('colours.product.gtin'))->helperText(__('colours.product.gtin_hint'))->regex('/^([0-9]{8}|[0-9]{12,14})$/')->maxLength(14)->nullable(),
            TextInput::make('mpn')->label(__('colours.product.mpn'))->helperText(__('colours.product.mpn_hint'))->maxLength(70)->nullable(),
            // The one-line recipe of a standard product or sample: one piece of this material per unit sold (STK-02, DBA-05).
            Select::make('material_id')
                ->label(__('admin_operations.variant_material.label'))
                ->helperText(__('admin_operations.variant_material.hint'))
                ->options(static fn (): array => Material::query()->where('unit', MaterialUnit::Piece->value)->where('is_active', true)->orderBy('code_key')->get()->mapWithKeys(static fn (Material $material): array => [$material->id => $material->code_key.' · '.$material->name])->all())
                ->searchable()
                ->visible(fn (): bool => $this->hasStockMaterial())
                ->exists('materials', 'id'),
            MinorUnitInput::make('base_price_minor')
                ->label(__('admin.catalog.base_price', ['currency' => app(BaseCurrency::class)->code()]))
                // Catalog prices are net amounts (FYT-36, Q-42); the screen says so where the figure is typed.
                ->helperText(static fn (): string => app(PriceEntry::class)->hint())
                ->visible(static fn (): bool => self::canSeePrices())
                ->disabled(static fn (): bool => ! self::canEditPrices())
                ->dehydrated(static fn (): bool => self::canEditPrices()),
            Select::make('status')->label(__('admin.catalog.status_label'))->options(EnumOptions::for(VariantStatus::class))->default('active')->required()
                ->disabled(static fn (?ProductVariant $record): bool => self::isUnpriced($record))
                ->dehydrated(static fn (?ProductVariant $record): bool => ! self::isUnpriced($record))
                ->helperText(static fn (?ProductVariant $record): ?string => self::isUnpriced($record) ? (string) __('admin.catalog.unpriced_variant_hint') : null),
            ...array_map(fn (string $column): TextInput => TextInput::make($column)
                ->label(__('product_form.variant_package.'.$column))
                ->helperText(__('product_form.variant_package.hint'))
                ->integer()->minValue(1)
                ->visible(fn (): bool => $this->hasFixedPackage()), self::PACKAGE_COLUMNS),
            TextInput::make('sort_order')->label(__('admin.catalog.sort_order'))->integer()->minValue(0)->default(0)->required(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.variant.one'))
            ->pluralModelLabel((string) __('model_labels.relation.variant.many'))
            ->recordTitleAttribute('sku_key')
            ->columns([
                TextColumn::make('sku_key')->label(__('admin.catalog.sku'))->searchable(),
                TextColumn::make('fabric')->label(__('order_ops.catalog.fabric'))
                    ->state(fn (ProductVariant $record): string => $this->fabricName($record)),
                ColorColumn::make('fabric_colour')->label(__('admin.catalog.colour'))->placeholder('—')
                    ->state(static fn (ProductVariant $record): ?string => $record->getAttribute('fabric_colour_value')),
                TextColumn::make('base_price_minor')
                    ->label(__('admin.catalog.base_price', ['currency' => app(BaseCurrency::class)->code()]))
                    ->visible(static fn (): bool => self::canSeePrices())
                    ->formatStateUsing(static fn (int $state): string => MinorUnitInput::format($state)),
                TextColumn::make('status')->label(__('admin.catalog.status_label')),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['fabric_colour_value' => DB::table('options')->select('colour_hex')->whereColumn('options.id', 'product_variants.fabric_option_id')->limit(1)]))
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make()->using(function (array $data): Model {
                    $product = $this->getOwnerRecord();
                    $variant = new ProductVariant($data);
                    $variant->setAttribute('material_id', $this->hasStockMaterial() ? ($data['material_id'] ?? null) : null);
                    $variant->setAttribute('product_id', $product->getKey());
                    $variant->setAttribute('option_signature', $this->signatureFor($data['fabric_option_id'] ?? null));
                    $variant->setAttribute('base_price_minor', self::canEditPrices() ? ($data['base_price_minor'] ?? 0) : 0);
                    $variant->setAttribute('status', app(VariantStatusRule::class)->initial(self::canEditPrices(), $data['status'] ?? null));
                    $variant->save();

                    return $variant;
                }),
            ])
            ->recordActions([EditAction::make()]);
    }

    /** @var array<int, string>|null read once per request */
    private ?array $fabricNames = null;

    private function fabricName(ProductVariant $variant): string
    {
        $fabric = $variant->getAttribute('fabric_option_id');

        if ($fabric === null) {
            return (string) __('order_ops.catalog.single_variant');
        }

        $this->fabricNames ??= $this->fabricOptions();

        return $this->fabricNames[(int) $fabric] ?? '—';
    }

    /**
     * The uniqueness key of a variant inside its product: its fabric where variants are fabrics, otherwise the single default variant.
     */
    private function signatureFor(mixed $fabricOptionId): string
    {
        return $fabricOptionId !== null && $fabricOptionId !== '' ? 'fabric:'.$fabricOptionId : self::DEFAULT_SIGNATURE;
    }

    private function signatureTaken(string $signature): bool
    {
        return ProductVariant::query()->where('product_id', $this->getOwnerRecord()->getKey())->where('option_signature', $signature)->exists();
    }

    /**
     * A standard product or sample leaves stock as one piece of its variant's material (STK-02); made-to-measure uses its recipe.
     */
    private function hasStockMaterial(): bool
    {
        $product = $this->getOwnerRecord();

        return $product instanceof Product && $product->type !== ProductType::MadeToMeasure;
    }

    private function hasFixedPackage(): bool
    {
        $product = $this->getOwnerRecord();

        return $product instanceof Product && $product->type === ProductType::Standard;
    }

    private function variantsAreFabrics(): bool
    {
        $product = $this->getOwnerRecord();

        return $product instanceof Product && $product->type->variantsAreFabrics();
    }

    /**
     * @return array<int, string>
     */
    private function fabricOptions(): array
    {
        return Option::query()
            ->with('translations')
            ->whereHas('group', static fn ($query) => $query->where('code_key', OptionGroup::FABRIC_CODE))
            ->get()
            ->mapWithKeys(static fn (Option $option): array => [$option->id => (string) ($option->translated('name', app()->getLocale()) ?? $option->value_key)])
            ->all();
    }

    private static function isUnpriced(?ProductVariant $record): bool
    {
        return app(VariantStatusRule::class)->isLocked($record, self::canEditPrices());
    }

    private static function canSeePrices(): bool
    {
        return (bool) Auth::user()?->can('view_prices');
    }

    private static function canEditPrices(): bool
    {
        return (bool) Auth::user()?->can('edit_prices');
    }
}
