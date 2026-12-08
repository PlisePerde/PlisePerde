<?php

declare(strict_types=1);

namespace App\Filament\Resources\Campaigns;

use App\Filament\Support\CatalogOptions;
use App\Models\Zone;
use App\Services\Production\RecipeTrialChoices;
use App\Services\Promotions\CampaignTrial;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

/**
 * "Which discount would this get?" for one product and size, answered by the cart's own rules (BE-02).
 */
final class CampaignTrialAction
{
    public static function make(): Action
    {
        return Action::make('trial')
            ->label(__('order_ops.campaign.trial'))
            ->color('gray')
            ->visible(static fn (): bool => CampaignResource::canViewAny())
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static fn (): array => self::fields());
    }

    /**
     * @return list<mixed>
     */
    private static function fields(): array
    {
        $limit = config()->integer('pricing.max_dimension_mm');
        $choices = static fn (Get $get): array => is_numeric($get('product_id')) ? app(RecipeTrialChoices::class)->groups((int) $get('product_id')) : [];
        $result = static function (Get $get) use ($choices): ?array {
            $zone = is_numeric($get('zone_id')) ? Zone::query()->find((int) $get('zone_id')) : null;

            if (! is_numeric($get('product_id')) || ! $zone instanceof Zone || ! is_numeric($get('quantity')) || (int) $get('quantity') < 1) {
                return null;
            }

            $options = array_values(array_filter(array_map(static fn (int $groupId): int => (int) $get('option_'.$groupId), array_keys($choices($get)))));
            $number = static fn (string $field): ?int => is_numeric($get($field)) ? (int) $get($field) : null;

            return app(CampaignTrial::class)->run((int) $get('product_id'), $number('variant_id'), $number('width_mm'), $number('height_mm'), $options, (int) $get('quantity'), $zone);
        };
        $size = static fn (string $name, string $label): TextInput => TextInput::make($name)->label(__($label))->integer()->minValue(1)->maxValue($limit)->suffix('mm')->live(onBlur: true);

        return [
            Select::make('product_id')->label(__('admin.recipes.product'))->searchable()->live()
                ->options(static fn (): array => CatalogOptions::products(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
            Select::make('variant_id')->label(__('order_ops.recipe.variant'))->live()->options(static fn (Get $get): array => is_numeric($get('product_id')) ? app(RecipeTrialChoices::class)->variants((int) $get('product_id')) : []),
            $size('width_mm', 'order_ops.recipe.width'),
            $size('height_mm', 'order_ops.recipe.height'),
            Group::make()->schema(static fn (Get $get): array => array_map(static fn (int $groupId, array $group): Select => Select::make('option_'.$groupId)->label($group['name'])->options($group['options'])->live(), array_keys($choices($get)), $choices($get))),
            TextInput::make('quantity')->label(__('admin.materials.quantity'))->integer()->minValue(1)->default(1)->live(onBlur: true),
            Select::make('zone_id')->label(__('order_ops.campaign.zone'))->live()->options(static fn (): array => Zone::query()->where('is_active', true)->orderBy('id')->pluck('code_key', 'id')->all()),
            TextEntry::make('problem')->label(__('order_ops.recipe.problem'))->color('danger')->visible(static fn (Get $get): bool => ($result($get)['error'] ?? null) !== null)->state(static fn (Get $get): ?string => $result($get)['error'] ?? null),
            TextEntry::make('total')->label(__('order_ops.campaign.line_total'))->placeholder('—')->state(static fn (Get $get): ?string => $result($get)['total'] ?? null),
            TextEntry::make('applied')->label(__('order_ops.campaign.applied'))->listWithLineBreaks()->placeholder(__('order_ops.campaign.none_applies'))->state(static fn (Get $get): array => $result($get)['applied'] ?? []),
        ];
    }
}
