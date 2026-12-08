<?php

declare(strict_types=1);

namespace App\Filament\Resources\Segments;

use App\Enums\SegmentMetric;
use App\Filament\Resources\Segments\Pages\CreateSegment;
use App\Filament\Resources\Segments\Pages\EditSegment;
use App\Filament\Resources\Segments\Pages\ListSegments;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\RowLookup;
use App\Jobs\RecomputeSegment;
use App\Models\Segment;
use App\Models\User;
use App\Services\Database\CodeKeyNormalizer;
use App\Services\Regions\BaseCurrency;
use App\Services\Segments\SegmentRuleSummary;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Rule based customer segments for campaign audiences (docs/06-panels/blueprints/admin-segment.md). Segments are switched off, never deleted.
 */
final class SegmentResource extends Resource
{
    private const string SPENT_METRIC = 'total_spent_minor';

    private const string GROUP_METRIC = 'customer_group';

    #[\Override]
    protected static ?string $model = Segment::class;

    #[\Override]
    protected static ?string $slug = 'segment';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function form(Schema $schema): Schema
    {
        $metric = static fn (Get $get): ?string => $get('metric');

        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code_key')->label(__('segments.code'))->required()->maxLength(64)->regex(CodeKeyNormalizer::PATTERN)->helperText(__('admin.catalog.code_key_format'))->validationMessages(['regex' => (string) __('admin.catalog.code_key_format')])->unique(ignoreRecord: true)
                    ->disabled(static fn (?Segment $record): bool => $record instanceof Segment)->dehydrated(static fn (?Segment $record): bool => ! $record instanceof Segment),
                TextInput::make('name')->label(__('segments.name'))->required()->maxLength(100),
                Select::make('match_mode')->label(__('segments.match_mode'))->required()->default('all')->options(['all' => __('segments.modes.all'), 'any' => __('segments.modes.any')]),
                Toggle::make('is_active')->label(__('segments.active'))->default(true),
            ]),
            FormLayout::card(__('form_layout.cards.rules'), [
                Repeater::make('rules')->label(__('segments.rules'))->relationship()->required()->minItems(1)->columnSpanFull()->columns(['default' => 1, 'md' => 2])->addActionLabel(__('segments.add_rule'))
                    ->mutateRelationshipDataBeforeCreateUsing(static fn (array $data): array => self::normalizeRule($data))
                    ->mutateRelationshipDataBeforeSaveUsing(static fn (array $data): array => self::normalizeRule($data))
                    ->schema([
                        Select::make('metric')->label(__('segments.metric'))->required()->live()->options(collect(SegmentMetric::cases())->mapWithKeys(static fn (SegmentMetric $metric): array => [$metric->value => (string) __('segments.metrics.'.$metric->value, ['currency' => app(BaseCurrency::class)->code()])])->all())
                            ->afterStateUpdated(static fn (Set $set, ?string $state): mixed => $set('operator', SegmentMetric::tryFrom((string) $state)?->operators()[0] ?? 'gte')),
                        Select::make('operator')->label(__('segments.operator'))->required()->default('gte')->options(static fn (Get $get): array => self::operatorOptions($metric($get))),
                        TextInput::make('value_integer')->label(__('segments.value'))->required(static fn (Get $get): bool => $metric($get) !== self::GROUP_METRIC)
                            ->visible(static fn (Get $get): bool => $metric($get) !== self::GROUP_METRIC)
                            ->inputMode('decimal')
                            ->regex(static fn (Get $get): string => self::valuePattern($metric($get)))
                            ->validationMessages(['regex' => (string) __('admin.errors.minor_unit_format')])
                            ->formatStateUsing(static fn (mixed $state, Get $get): mixed => $state !== null && $metric($get) === self::SPENT_METRIC ? MinorUnitInput::format((int) $state) : ($state === null ? null : (string) $state))
                            ->dehydrateStateUsing(static fn (mixed $state, Get $get): int => $metric($get) === self::SPENT_METRIC ? MinorUnitInput::parse((string) $state) : (int) $state),
                        Select::make('group_value')->label(__('segments.customer_group'))->required()
                            ->visible(static fn (Get $get): bool => $metric($get) === self::GROUP_METRIC)
                            ->afterStateHydrated(static fn (Select $component, Get $get): mixed => $component->state($get('value_integer')))
                            ->options(static fn (): array => DB::table('customer_groups')->orderBy('name')->pluck('name', 'id')->all()),
                        TextInput::make('window_days')->label(__('segments.window_days'))->suffix(__('units.days'))->integer()->minValue(1)
                            ->visible(static fn (Get $get): bool => SegmentMetric::tryFrom((string) $metric($get))?->isWindowed() === true),
                    ]),
                ...SegmentGuardFields::make(self::normalizeRule(...)),
            ]),
        ]);
    }

    /**
     * A typed rule value as it is stored: money in minor units, everything else a whole number.
     */
    public static function storedValue(string $metric, mixed $typed): int
    {
        if ($typed === null || $typed === '') {
            return 0;
        }

        return $metric === self::SPENT_METRIC ? MinorUnitInput::parse((string) $typed) : (int) $typed;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('segments.name'))->searchable()
                    ->description(static fn (Segment $record): string => app(SegmentRuleSummary::class)->of($record)),
                TextColumn::make('code_key')->label(__('segments.code')),
                TextColumn::make('match_mode')->label(__('segments.match_mode'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('segments.modes.'.$state)),
                TextColumn::make('members')->label(__('segments.members'))->state(static fn (Segment $record): int => (int) $record->getAttribute('member_total')),
                TextColumn::make('last_computed_at')->label(__('segments.last_computed'))->dateTime()->placeholder(__('order_ops.segment.computing')),
                TextColumn::make('used_by')->label(__('order_ops.segment.used_by'))->state(static fn (Segment $record): int => (int) $record->getAttribute('promotion_total')),
                IconColumn::make('is_active')->label(__('segments.active'))->boolean(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('rules')->addSelect([
                'member_total' => RowLookup::count('segment_members', 'segment_id', 'segments'),
                'promotion_total' => RowLookup::count('promotion_eligibilities', 'segment_id', 'segments'),
            ]))
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('is_active')->label(__('segments.active')),
                SelectFilter::make('match_mode')->label(__('segments.match_mode'))->options(['all' => __('segments.modes.all'), 'any' => __('segments.modes.any')]),
            ])
            ->recordActions([EditAction::make(), SegmentMembersAction::make(), self::recomputeAction()]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeRule(array $data): array
    {
        $metric = (string) $data['metric'];

        if ($metric === self::GROUP_METRIC) {
            $data['value_integer'] = (int) $data['group_value'];
        }

        unset($data['group_value']);

        return array_merge($data, [
            'currency_code' => $metric === self::SPENT_METRIC ? app(BaseCurrency::class)->code() : null,
            'window_days' => SegmentMetric::tryFrom($metric)?->isWindowed() === true && ($data['window_days'] ?? '') !== '' ? (int) $data['window_days'] : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function operatorOptions(?string $metric): array
    {
        $operators = SegmentMetric::tryFrom((string) $metric)?->operators() ?? ['eq', 'gte', 'lte'];

        return collect($operators)->mapWithKeys(static fn (string $operator): array => [$operator => (string) __('segments.operators.'.$operator)])->all();
    }

    private static function valuePattern(?string $metric): string
    {
        return match (true) {
            $metric === self::SPENT_METRIC => MinorUnitInput::PATTERN,
            SegmentMetric::tryFrom((string) $metric)?->isFlag() === true => '/^[01]$/',
            default => '/^\d{1,15}$/',
        };
    }

    private static function recomputeAction(): Action
    {
        return Action::make('recompute')
            ->label(__('segments.recompute'))
            ->visible(static function (Segment $record): bool {
                $user = Auth::user();

                return $user instanceof User && $user->can('update', $record);
            })
            ->action(static function (Segment $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                RecomputeSegment::dispatch($record->id, $actor->id);
                Notification::make()->title(__('segments_job.queued'))->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSegments::route('/'),
            'create' => CreateSegment::route('/create'),
            'edit' => EditSegment::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.segment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('segments.title');
    }
}
