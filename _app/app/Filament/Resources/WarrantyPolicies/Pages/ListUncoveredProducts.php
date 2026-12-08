<?php

declare(strict_types=1);

namespace App\Filament\Resources\WarrantyPolicies\Pages;

use App\Enums\WarrantyComponent;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\WarrantyPolicies\WarrantyPolicyResource;
use App\Filament\Schemas\EnumOptions;
use App\Models\Product;
use App\Models\User;
use App\Models\WarrantyPolicy;
use App\Services\Localization\Locales;
use App\Services\Warranty\UncoveredProducts;
use App\Services\Warranty\WarrantyBulkDefine;
use App\Settings\ReturnSettings;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Published products sold without any warranty term, with one step to give a term to several of them
 * (docs/06-panels/blueprints/admin-warranty-policy.md, R-02).
 */
final class ListUncoveredProducts extends Page implements HasTable
{
    use InteractsWithTable;

    #[\Override]
    protected static string $resource = WarrantyPolicyResource::class;

    public function mount(): void
    {
        abort_unless(WarrantyPolicyResource::canViewAny(), 403);
    }

    public function getTitle(): string
    {
        return __('order_ops.warranty.uncovered');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(static function (): Builder {
                $locale = app(Locales::class)->default()->code;

                return app(UncoveredProducts::class)->query()->addSelect([
                    'product_name' => DB::table('product_translations')->select('name')->whereColumn('product_translations.product_id', 'products.id')->where('locale', $locale)->limit(1),
                ]);
            })
            ->columns([
                TextColumn::make('name')->label(__('admin.orders.product'))->state(static fn (Product $record): string => (string) ($record->getAttribute('product_name') ?? '#'.$record->id))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereIn('products.id', DB::table('product_translations')->select('product_id')->whereLike('name', '%'.$search.'%'))),
            ])
            ->defaultSort('id', 'desc')
            ->recordUrl(static fn (Product $record): ?string => ProductResource::canEdit($record) ? ProductResource::getUrl('edit', ['record' => $record]) : null)
            ->toolbarActions([$this->defineAction()])
            ->emptyStateHeading(__('order_ops.warranty.all_covered'));
    }

    private function defineAction(): BulkAction
    {
        return BulkAction::make('defineWarranty')->label(__('order_ops.warranty.define'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => self::mayDefine())
            ->schema([
                Select::make('component_key')->label(__('admin.warranty.component'))->required()->options(EnumOptions::for(WarrantyComponent::class)),
                TextInput::make('warranty_months')->label(__('admin.warranty.months'))->required()->integer()
                    ->minValue(static fn (): int => app(ReturnSettings::class)->min_warranty_months ?? 1)->maxValue(config()->integer('panel_limits.warranty.max_months')),
            ])
            ->action(static function (Collection $records, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayDefine(), 403);
                $component = $data['component_key'] instanceof WarrantyComponent ? $data['component_key'] : WarrantyComponent::from((string) $data['component_key']);
                $ids = array_values($records->map(static fn (mixed $record): int => $record instanceof Product ? $record->id : 0)->filter()->all());
                $count = app(WarrantyBulkDefine::class)->define($ids, $component, (int) $data['warranty_months'], $actor);
                Notification::make()->success()->title(__('order_ops.warranty.defined', ['count' => $count]))->send();
            });
    }

    private static function mayDefine(): bool
    {
        return (bool) Auth::user()?->can('create', WarrantyPolicy::class);
    }
}
