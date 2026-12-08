<?php

declare(strict_types=1);

namespace App\Filament\Resources\BankStatements;

use App\Filament\Resources\BankStatements\Pages\ListBankStatementLines;
use App\Filament\Support\PanelMoney;
use App\Models\BankStatementLine;
use App\Models\User;
use App\Services\Payments\Statements\BankStatementMatcher;
use App\Services\Payments\Statements\BankStatements;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Bank movements at /admin/bank-statement/ (docs/06-panels/blueprints/admin-bank-statement.md): import a bank export, see
 * which open transfer each movement fits, approve it or set it aside. Nothing is approved by itself.
 */
final class BankStatementLineResource extends Resource
{
    private const string PERMISSION = 'approve_bank_transfer';

    #[\Override]
    protected static ?string $model = BankStatementLine::class;

    #[\Override]
    protected static ?string $slug = 'bank-statement';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booked_on')->label(__('bank_statement.booked_on'))->date()->sortable(),
                TextColumn::make('amount_minor')->label(__('bank_statement.amount'))->sortable()
                    ->state(static fn (BankStatementLine $record): string => PanelMoney::format($record->amount_minor, $record->currency_code)),
                TextColumn::make('description')->label(__('bank_statement.description'))->wrap()->searchable(),
                TextColumn::make('payer')->label(__('bank_statement.payer'))->placeholder('—')->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('bank_statement.statuses.'.$state)),
                TextColumn::make('suggestion')->label(__('bank_statement.suggestion'))->placeholder('—')->listWithLineBreaks()->limitList(3)
                    ->state(static fn (BankStatementLine $record): array => $record->status === BankStatementLine::OPEN ? array_values(self::options($record)) : []),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options((array) __('bank_statement.statuses'))->default(BankStatementLine::OPEN),
            ])
            ->recordActions([self::approveAction(), self::dismissAction()])
            ->emptyStateHeading(__('bank_statement.empty'));
    }

    public static function getPages(): array
    {
        return ['index' => ListBankStatementLines::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('bank_statement.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bank_statement.title');
    }

    /**
     * @return array<int, string> transfer id => "order · amount · why it is suggested"
     */
    private static function options(BankStatementLine $line): array
    {
        $options = [];

        foreach (app(BankStatementMatcher::class)->candidates($line) as $candidate) {
            $options[$candidate['payment_id']] = $candidate['order_number'].' · '.PanelMoney::format($candidate['amount_minor'], $line->currency_code).' · '.__('bank_statement.strengths.'.$candidate['strength']);
        }

        return $options;
    }

    private static function approveAction(): Action
    {
        return Action::make('approve')->label(__('bank_statement.approve'))->color('success')
            ->visible(static fn (BankStatementLine $record): bool => $record->status === BankStatementLine::OPEN && (bool) Auth::user()?->can(self::PERMISSION) && self::options($record) !== [])
            ->modalDescription(__('bank_statement.approve_help'))
            ->schema(static fn (BankStatementLine $record): array => [
                Select::make('payment_id')->label(__('bank_statement.suggestion'))->required()->options(self::options($record)),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            ])
            ->action(static function (BankStatementLine $record, array $data): void {
                $done = app(BankStatements::class)->approve($record, (int) $data['payment_id'], (string) $data['note'], self::actor());
                $notification = Notification::make()->title(__($done ? 'bank_statement.approved' : 'bank_statement.refused'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function dismissAction(): Action
    {
        return Action::make('dismiss')->label(__('bank_statement.dismiss'))->color('gray')->requiresConfirmation()
            ->modalDescription(__('bank_statement.dismiss_help'))
            ->visible(static fn (BankStatementLine $record): bool => $record->status === BankStatementLine::OPEN && (bool) Auth::user()?->can(self::PERMISSION))
            ->action(static function (BankStatementLine $record): void {
                $done = app(BankStatements::class)->dismiss($record, self::actor());
                $notification = Notification::make()->title(__($done ? 'bank_statement.dismissed' : 'bank_statement.refused'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function actor(): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can(self::PERMISSION), 403);

        return $actor;
    }
}
