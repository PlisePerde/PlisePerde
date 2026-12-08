<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\AiContentType;
use App\Models\AiGeneration;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Earlier texts (BM-01): a person's own, so a preview left behind can be opened again and applied; with
 * `view_all_ai_content` everybody's, read only. Each row shows the tokens the provider counted (BM-03).
 */
final class AiHistoryTable
{
    private const string EVERYBODY = 'view_all_ai_content';

    public static function seesEverybody(): bool
    {
        return (bool) Auth::user()?->can(self::EVERYBODY);
    }

    /**
     * @param  callable(AiGeneration): void  $open
     */
    public static function make(Table $table, callable $open): Table
    {
        $own = static fn (AiGeneration $record): bool => (int) $record->getAttribute('user_id') === (int) Auth::id();

        return $table
            ->heading(static fn (): string => (string) __(self::seesEverybody() ? 'content_followups.ai.history_all' : 'order_ops.ai.history'))
            ->query(static fn (): Builder => AiGeneration::query()->when(! self::seesEverybody(), static fn (Builder $query): Builder => $query->where('user_id', (int) Auth::id())))
            ->columns([
                TextColumn::make('created_at')->label(__('order_ops.ai.when'))->dateTime(),
                TextColumn::make('person')->label(__('content_followups.ai.person'))->visible(static fn (): bool => self::seesEverybody())->placeholder('—')
                    ->state(static fn (AiGeneration $record): ?string => self::personName($record)),
                TextColumn::make('content_type')->label(__('ai_content.fields.type'))->formatStateUsing(static fn (AiContentType $state): string => (string) __('ai_content.types.'.$state->value)),
                TextColumn::make('locale')->label(__('ai_content.fields.locale')),
                TextColumn::make('output')->label(__('ai_content.preview'))->limit(80)->wrap(),
                TextColumn::make('tokens')->label(__('content_followups.ai.tokens'))->placeholder('—')
                    ->state(static fn (AiGeneration $record): ?string => $record->input_tokens === null && $record->output_tokens === null ? null : ($record->input_tokens ?? 0).' / '.($record->output_tokens ?? 0)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('order_ops.ai.statuses.'.$state))
                    ->color(static fn (string $state): string => $state === AiGeneration::STATUS_APPLIED ? 'success' : 'gray'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('user_id')->label(__('content_followups.ai.person'))->visible(static fn (): bool => self::seesEverybody())
                    ->options(static fn (): array => User::query()->listable()->whereIn('id', AiGeneration::query()->select('user_id'))->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('content_type')->label(__('ai_content.fields.type'))
                    ->options(static fn (): array => collect(AiContentType::cases())->mapWithKeys(static fn (AiContentType $type): array => [$type->value => (string) __('ai_content.types.'.$type->value)])->all()),
            ])
            ->recordActions([
                Action::make('reopen')->label(__('order_ops.ai.open'))
                    ->visible($own)
                    ->action(static function (AiGeneration $record) use ($open, $own): void {
                        abort_unless($own($record), 403);
                        $open($record);
                    }),
                // Somebody else's text can be read, never applied from here.
                Action::make('read')->label(__('content_followups.ai.read'))->color('gray')
                    ->visible(static fn (AiGeneration $record): bool => ! $own($record) && self::seesEverybody())
                    ->authorize(static fn (): bool => self::seesEverybody())
                    ->modalSubmitAction(false)
                    ->schema([
                        TextEntry::make('topic')->label(__('ai_content.fields.topic'))->placeholder('—'),
                        TextEntry::make('instruction')->label(__('ai_content.fields.instruction'))->placeholder('—'),
                        TextEntry::make('applied_to')->label(__('content_followups.ai.applied_to'))->placeholder('—'),
                        TextEntry::make('output')->label(__('ai_content.preview'))->columnSpanFull(),
                    ]),
            ])
            ->emptyStateHeading(__('order_ops.ai.empty'));
    }

    private static function personName(AiGeneration $record): ?string
    {
        $id = $record->getAttribute('user_id');

        return $id === null ? null : User::query()->whereKey($id)->value('name');
    }
}
