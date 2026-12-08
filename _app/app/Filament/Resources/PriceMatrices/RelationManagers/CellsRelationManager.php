<?php

declare(strict_types=1);

namespace App\Filament\Resources\PriceMatrices\RelationManagers;

use App\Enums\PriceMatrixStatus;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\PriceMatrix;
use App\Models\PriceMatrixCell;
use App\Services\Audit\AuditLogger;
use App\Services\Pricing\PriceEntry;
use App\Services\Pricing\PriceMatrixDiff;
use App\Services\Regions\BaseCurrency;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

/**
 * The cells of one price table. A table in force (or archived) is read only; a draft can be corrected cell by cell, and only by
 * someone who may edit prices (FYT-20). The same (width, height) pair cannot appear twice.
 */
final class CellsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'cells';

    public function isReadOnly(): bool
    {
        $matrix = $this->getOwnerRecord();

        return ! ($matrix instanceof PriceMatrix && $matrix->status === PriceMatrixStatus::Draft && Auth::user()?->can('edit_prices') === true);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.price_table.cells');
    }

    public function form(Schema $schema): Schema
    {
        $unique = fn (string $other): \Closure => fn (Unique $rule, Get $get): Unique => $rule->where('price_matrix_id', $this->getOwnerRecord()->getKey())->where($other, $get($other));

        return $schema->components([
            TextInput::make('width_max_mm')->label(__('admin.price_table.width_mm'))->required()->numeric()->integer()->minValue(1)->maxValue(100000)->unique(ignoreRecord: true, modifyRuleUsing: $unique('height_max_mm')),
            TextInput::make('height_max_mm')->label(__('admin.price_table.height_mm'))->required()->numeric()->integer()->minValue(1)->maxValue(100000),
            MinorUnitInput::make('amount_minor')->label(__('admin.price_table.amount', ['currency' => app(BaseCurrency::class)->code()]))->helperText(static fn (): string => app(PriceEntry::class)->hint())->required(),
        ])->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.price_cell.one'))
            ->pluralModelLabel((string) __('model_labels.relation.price_cell.many'))
            ->columns([
                TextColumn::make('width_max_mm')->label(__('admin.price_table.width_mm'))->sortable(),
                TextColumn::make('height_max_mm')->label(__('admin.price_table.height_mm'))->sortable(),
                TextColumn::make('amount_minor')->label(__('admin.price_table.amount', ['currency' => app(BaseCurrency::class)->code()]))->formatStateUsing(static fn (int $state): string => MinorUnitInput::format($state))->alignEnd(),
                // The preview of a draft against the version in force (pricing-engine.md §3), coloured by direction.
                TextColumn::make('previous_amount')->label(__('price_table_import.previous'))->placeholder('—')->alignEnd()->visible(fn (): bool => $this->previousMatrix() instanceof PriceMatrix)
                    ->state(fn (PriceMatrixCell $record): ?string => ($old = $this->previousAmount($record)) === null ? null : MinorUnitInput::format($old)),
                TextColumn::make('change')->label(__('price_table_import.change'))->badge()->visible(fn (): bool => $this->previousMatrix() instanceof PriceMatrix)
                    ->state(fn (PriceMatrixCell $record): string => $this->changeOf($record))
                    ->formatStateUsing(static fn (string $state): string => (string) __('price_table_import.changes.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        'new' => 'success',
                        'up' => 'warning',
                        'down' => 'info',
                        default => 'gray',
                    }),
            ])
            ->description(fn (): ?string => $this->diffSummary())
            ->defaultSort('width_max_mm')
            ->headerActions([CreateAction::make()->after(fn (Model $record) => $this->audit('cell_added', ['new' => $this->valuesOf($record)]))])
            ->recordActions([
                EditAction::make()->after(fn (Model $record) => $this->audit('cell_changed', ['old' => array_intersect_key($record->getPrevious(), $record->getChanges()), 'new' => $record->getChanges()])),
                DeleteAction::make()->after(fn (Model $record) => $this->audit('cell_removed', ['old' => $this->valuesOf($record)])),
            ]);
    }

    private ?PriceMatrix $previous = null;

    /** @var array<string, int>|null */
    private ?array $previousAmounts = null;

    private function previousMatrix(): ?PriceMatrix
    {
        $matrix = $this->getOwnerRecord();

        if (! $matrix instanceof PriceMatrix || $matrix->status !== PriceMatrixStatus::Draft) {
            return null;
        }

        return $this->previous ??= app(PriceMatrixDiff::class)->previousOf($matrix);
    }

    private function previousAmount(PriceMatrixCell $cell): ?int
    {
        $previous = $this->previousMatrix();
        $this->previousAmounts ??= $previous instanceof PriceMatrix ? app(PriceMatrixDiff::class)->amounts($previous->id) : [];

        return $this->previousAmounts[PriceMatrixDiff::key($cell->width_max_mm, $cell->height_max_mm)] ?? null;
    }

    private function changeOf(PriceMatrixCell $cell): string
    {
        $old = $this->previousAmount($cell);

        return match (true) {
            $old === null => 'new',
            $cell->amount_minor > $old => 'up',
            $cell->amount_minor < $old => 'down',
            default => 'same',
        };
    }

    private function diffSummary(): ?string
    {
        $previous = $this->previousMatrix();
        $matrix = $this->getOwnerRecord();

        if (! $previous instanceof PriceMatrix || ! $matrix instanceof PriceMatrix) {
            return null;
        }

        return (string) __('price_table_import.diff_summary', array_intersect_key(app(PriceMatrixDiff::class)->summary($matrix, $previous), ['changed' => 0, 'added' => 0, 'removed' => 0]));
    }

    /**
     * Price data is sensitive: every cell change of a draft leaves a record of who set which value (ADM-14).
     *
     * @param  array<string, mixed>  $values
     */
    private function audit(string $event, array $values): void
    {
        $matrix = $this->getOwnerRecord();

        app(AuditLogger::class)->record('pricing', $event, 'Price table cell '.$event, ['price_matrix' => $matrix instanceof PriceMatrix ? $matrix->code_key : null] + $values, $matrix);
    }

    /**
     * @return array<string, mixed>
     */
    private function valuesOf(Model $cell): array
    {
        return $cell->only(['width_max_mm', 'height_max_mm', 'amount_minor']);
    }

    protected function canCreate(): bool
    {
        return ! $this->isReadOnly();
    }

    protected function canEdit(Model $record): bool
    {
        return $record instanceof PriceMatrixCell && ! $this->isReadOnly();
    }

    protected function canDelete(Model $record): bool
    {
        return $record instanceof PriceMatrixCell && ! $this->isReadOnly();
    }
}
