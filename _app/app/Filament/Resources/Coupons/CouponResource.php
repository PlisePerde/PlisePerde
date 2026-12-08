<?php

declare(strict_types=1);

namespace App\Filament\Resources\Coupons;

use App\Enums\PromotionKind;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Filament\Resources\Coupons\RelationManagers\CodesRelationManager;
use App\Models\Promotion;
use App\Models\PromotionCode;
use App\Services\Promotions\CouponCodeNormalizer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * Discount codes (docs/06-panels/blueprints/admin-coupon.md). Amounts are typed in lira and stored in kuruş; promotions are never deleted.
 */
final class CouponResource extends Resource
{
    /** `promotion_codes.code_key` is VARCHAR(32). */
    private const int CODE_MAX = 32;

    #[Override]
    protected static ?string $model = Promotion::class;

    #[Override]
    protected static ?string $slug = 'coupon';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    public static function form(Schema $schema): Schema
    {
        return PromotionFormSchema::layout($schema, [
            TextInput::make('code')->label(__('admin.coupons.code'))->required()->maxLength(self::CODE_MAX)->regex(config()->string('coupons.code_pattern').'i')

                ->disabled(static fn (?Promotion $record): bool => $record instanceof Promotion)->dehydrated(static fn (?Promotion $record): bool => ! $record instanceof Promotion)
                ->rule(static fn (TextInput $component): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($component): void {
                    if (DB::table('promotion_codes')->where('code_key', CouponCodeNormalizer::normalize((string) $value))->exists()) {
                        $fail((string) __('validation.unique', ['attribute' => $component->getValidationAttribute()]));
                    }
                }, static fn (?Promotion $record): bool => ! $record instanceof Promotion),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // The first code created is the one the editor typed; generated batches come after it.
                TextColumn::make('first_code')->label(__('admin.coupons.code'))->placeholder('—')
                    ->description(static fn (Promotion $record, ListCoupons $livewire): ?string => self::codeNote($record, (string) $livewire->getTableSearch()))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('codes', static fn (Builder $codes): Builder => $codes->whereLike('code_key', '%'.CouponCodeNormalizer::normalize(addcslashes($search, '%_\\')).'%'))),
                TextColumn::make('title')->label(__('campaigns.campaign'))->searchable()->placeholder('—'),
                TextColumn::make('codes_count')->label(__('admin.coupons.code_count'))->numeric()->sortable()->toggleable(),
                PromotionTable::typeColumn(),
                TextColumn::make('usage_count')->label(__('campaigns.used'))->numeric()->sortable(),
                TextColumn::make('usage_limit')->label(__('campaigns.total_limit'))->numeric()->placeholder('—'),
                TextColumn::make('per_customer_limit')->label(__('campaigns.customer_limit'))->numeric()->placeholder('—'),
                PromotionTable::statusColumn(),
                TextColumn::make('ends_at')->label(__('admin.coupons.ends'))->dateTime()->sortable()->placeholder('—'),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['first_code' => PromotionCode::query()->select('code_key')->whereColumn('promotion_id', 'promotions.id')->orderBy('id')->limit(1)])->withCount('codes'))
            ->defaultSort('id', 'desc')
            ->filters([
                PromotionTable::statusFilter(),
                PromotionTable::typeFilter(),
                PromotionTable::dateFilter(),
            ])
            ->recordActions([EditAction::make(), PromotionTable::toggleAction(), PromotionResultActions::uses()]);
    }

    /**
     * Under the first code: the code a search matched when it is another one, else how many more there are.
     */
    private static function codeNote(Promotion $coupon, string $search): ?string
    {
        $first = (string) $coupon->getAttribute('first_code');
        $typed = CouponCodeNormalizer::normalize($search);

        if ($typed !== '' && ! str_contains($first, $typed)) {
            $match = $coupon->codes()->whereLike('code_key', '%'.addcslashes($typed, '%_\\').'%')->orderBy('id')->value('code_key');

            if ($match !== null) {
                return (string) __('order_ops.campaign.matched_code', ['code' => $match]);
            }
        }

        $others = (int) $coupon->getAttribute('codes_count') - 1;

        return $others > 0 ? (string) __('order_ops.campaign.more_codes', ['count' => $others]) : null;
    }

    /**
     * @return Builder<Promotion>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return Promotion::query()->where('kind', PromotionKind::Code->value);
    }

    public static function getRelations(): array
    {
        return [CodesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.coupon');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.coupons.title');
    }
}
