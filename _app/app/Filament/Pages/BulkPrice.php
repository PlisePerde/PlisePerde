<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Exceptions\Pricing\BulkPriceException;
use App\Filament\Pages\Concerns\ListsBulkPriceHistory;
use App\Filament\Pages\Concerns\PreviewsBulkPrice;
use App\Filament\Pages\Concerns\TransfersBulkPriceSheet;
use App\Filament\Schemas\BulkPriceScopeCard;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\BulkPricePreviewRows;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\BulkPriceChange;
use App\Services\Pricing\BulkPricePreview;
use App\Services\Pricing\BulkPriceScope;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Bulk price rise or cut with preview, schedule and undo (docs/06-panels/blueprints/admin-bulk-price.md, T-3.8.02). The selection is a
 * category, a brand, a tag, a supplier, hand-picked products and shared option groups; an Excel / CSV file can carry exact new prices instead (T-3.8.03).
 * Only holders of `bulk_update_prices` may open the page or use any of its actions; each action checks that again.
 *
 * @property-read Schema $form
 */
final class BulkPrice extends Page implements HasTable
{
    use InteractsWithTable;
    use ListsBulkPriceHistory;
    use PreviewsBulkPrice;
    use TransfersBulkPriceSheet;

    #[\Override]
    protected static ?string $slug = 'bulk-price';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('bulk_update_prices');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.bulk_price.title');
    }

    public function getTitle(): string
    {
        return __('admin.bulk_price.title');
    }

    public function mount(): void
    {
        $this->form->fill(['mode' => BulkPriceChange::MODE_PERCENT, 'include_overrides' => false]);
    }

    /**
     * The note and the time say nothing about prices; any other change of the form makes the preview stale.
     */
    public function updated(string $property): void
    {
        if (str_starts_with($property, 'data.') && ! in_array($property, ['data.note', 'data.run_at'], true) && $this->sheetChanges === []) {
            $this->forgetPreview();
        }
    }

    public function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            BulkPriceScopeCard::make(),
            FormLayout::card(__('form_layout.cards.bulk_change'), [
                Select::make('mode')->label(__('admin.bulk_price.mode'))->required(fn (): bool => $this->sheetChanges === [])->live()->options([BulkPriceChange::MODE_PERCENT => __('admin.bulk_price.modes.percent'), BulkPriceChange::MODE_FIXED => __('admin.bulk_price.modes.fixed')]),
                MinorUnitInput::make('value', signed: true)->label(__('admin.bulk_price.value'))->required(fn (): bool => $this->sheetChanges === [])->helperText(__('admin.bulk_price.value_help', ['currency' => app(BaseCurrency::class)->code()])),
                DateTimePicker::make('run_at')->label(__('admin.bulk_price.run_at'))->timezone(fn (): string => app(GeneralSettings::class)->timezone)->after('now'),
                Toggle::make('include_overrides')->label(__('admin.bulk_price.include_overrides')),
                TextInput::make('note')->label(__('admin.orders.note'))->maxLength(500)->columnSpanFull(),
            ]),
        ])->statePath('data');
    }

    public function table(Table $table): Table
    {
        return $this->historyTable($table);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('previewChange'),
            Callout::make($this->pendingSheetName)->description(__('price_sheet_reading.reading'))->info()->visible(fn (): bool => $this->parseTicket !== '')->extraAttributes(['wire:poll.2s' => 'collectSheet']),
            Callout::make($this->sheetName)->description(__('admin.bulk_price.sheet_active'))->info()->visible(fn (): bool => $this->sheetChanges !== []),
            Section::make(__('admin.bulk_price.preview'))->visible(fn (): bool => $this->preview !== [])->schema([
                Callout::make(fn (): string => $this->oncePerPreview('summary', fn (): string => app(BulkPricePreviewRows::class)->summary($this->preview)))->info()
                    ->description(fn (): string => (string) __('order_ops.bulk_price.page_of', ['page' => $this->previewPage, 'pages' => BulkPricePreviewRows::pages(count($this->preview))])),
                Callout::make(fn (): string => (string) __('order_ops.bulk_price.below_cost', ['count' => $this->belowCost()]))->danger()
                    ->description(__('order_ops.bulk_price.below_cost_help'))
                    ->visible(fn (): bool => (bool) Auth::user()?->can('view_costs') && $this->belowCost() > 0),
                // Every cell of the table asks for this state, so the page is worked out once per request (AE-04).
                $this->previewTable('preview_rows')->state(fn (): array => $this->oncePerPreview('page:'.$this->previewPage, fn (): array => app(BulkPricePreviewRows::class)->page($this->preview, $this->previewPage))),
                Actions::make([
                    Action::make('previousPage')->label(__('order_ops.bulk_price.previous'))->color('gray')->disabled(fn (): bool => $this->previewPage <= 1)
                        ->visible(static fn (): bool => self::canAccess())
                        ->action(function (): void {
                            abort_unless(self::canAccess(), 403);
                            $this->previewPage--;
                        }),
                    Action::make('nextPage')->label(__('order_ops.bulk_price.next'))->color('gray')->disabled(fn (): bool => $this->previewPage >= BulkPricePreviewRows::pages(count($this->preview)))
                        ->visible(static fn (): bool => self::canAccess())
                        ->action(function (): void {
                            abort_unless(self::canAccess(), 403);
                            $this->previewPage++;
                        }),
                ])->visible(fn (): bool => BulkPricePreviewRows::pages(count($this->preview)) > 1),
            ]),
            Section::make(__('admin.bulk_price.history'))->schema([EmbeddedTable::make()]),
        ]);
    }

    /**
     * A catalogue amount the way the shop prints money (one formatter, locale grouping, base currency).
     */
    public function money(int $minor): string
    {
        $base = app(BaseCurrency::class);

        return app(MoneyFormatter::class)->format(Money::ofMinor($minor, $base->code(), $base->exponent()), app()->getLocale());
    }

    public function previewChange(): void
    {
        $this->authorizeAction();
        $this->forgetSheet();
        [$productIds, $mode, $value, $overrides, $optionGroupIds] = $this->input();
        $this->preview = app(BulkPriceChange::class)->preview($productIds, $mode, $value, $overrides, $optionGroupIds);
        $this->previewFingerprint = $this->preview === [] ? '' : BulkPricePreview::fingerprint([$productIds, $mode, $value, $overrides, $optionGroupIds], $this->preview);

        if ($this->preview === []) {
            Notification::make()->title(__('admin.bulk_price.nothing'))->warning()->send();
        }
    }

    public function applyChange(bool $largeChangeConfirmed = false): void
    {
        $actor = $this->authorizeAction();
        $state = $this->form->getState();

        if (! $this->previewIsCurrent()) {
            $this->forgetPreview();
            Notification::make()->title(__('order_ops.bulk_price.preview_first'))->warning()->send();

            return;
        }

        if (! $largeChangeConfirmed && BulkPricePreview::hasLargeChange($this->preview)) {
            Notification::make()->title(__('order_ops.bulk_price.confirm_large_needed'))->warning()->send();

            return;
        }

        $runAt = isset($state['run_at']) && $state['run_at'] !== '' ? CarbonImmutable::parse((string) $state['run_at']) : null;
        $note = isset($state['note']) && $state['note'] !== '' ? (string) $state['note'] : null;

        try {
            if ($this->sheetChanges !== []) {
                $batch = app(BulkPriceChange::class)->applySheet($this->sheetChanges, $note ?? __('admin.bulk_price.sheet_note', ['name' => $this->sheetName]), $actor->id, $runAt);
                app(AuditLogger::class)->record('pricing', 'bulk_price_changed', 'Bulk price change from a spreadsheet', ['batch' => $batch, 'mode' => BulkPriceChange::MODE_SHEET, 'prices' => count($this->sheetChanges), 'scheduled' => $runAt?->toIso8601String()], null, $actor);
                $this->startOver();
                Notification::make()->title(__('admin.bulk_price.applied'))->success()->send();

                return;
            }

            [$productIds, $mode, $value, $overrides, $optionGroupIds] = $this->input();
            $batch = app(BulkPriceChange::class)->apply($productIds, $mode, $value, $overrides, $note, $actor->id, $runAt, $optionGroupIds);
            app(AuditLogger::class)->record('pricing', 'bulk_price_changed', 'Bulk price change', ['batch' => $batch, 'mode' => $mode, 'value' => $value, 'products' => count($productIds), 'option_groups' => count($optionGroupIds), 'scheduled' => $runAt?->toIso8601String()], null, $actor);
            $this->startOver();
            Notification::make()->title(__('admin.bulk_price.applied'))->success()->send();
        } catch (BulkPriceException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
        }
    }

    private function previewIsCurrent(): bool
    {
        if ($this->previewFingerprint === '') {
            return false;
        }

        try {
            if ($this->sheetChanges !== []) {
                return hash_equals($this->previewFingerprint, BulkPricePreview::fingerprint([$this->sheetChanges], app(BulkPriceChange::class)->previewSheet($this->sheetChanges)));
            }

            $input = $this->input();

            return hash_equals($this->previewFingerprint, BulkPricePreview::fingerprint($input, app(BulkPriceChange::class)->preview(...$input)));
        } catch (BulkPriceException) {
            return false;
        }
    }

    /**
     * After a change is written the form is empty again, so the same change cannot be sent a second time by one more click.
     */
    private function startOver(): void
    {
        $this->forgetSheet();
        $this->forgetPreview();
        $this->data = [];
        $this->mount();
    }

    private function confirmationText(): ?string
    {
        if ($this->preview === []) {
            return null;
        }

        return (string) __('order_ops.bulk_price.confirm', [
            'products' => count(array_unique(array_filter(array_column($this->preview, 'product_id')))),
            'prices' => count($this->preview),
            'difference' => $this->money(BulkPricePreview::largestDifference($this->preview)),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label(__('admin.bulk_price.preview'))->action(fn () => $this->previewChange()),
            Action::make('apply')->label(__('admin.bulk_price.apply'))->requiresConfirmation()->color('danger')
                ->disabled(fn (): bool => $this->previewFingerprint === '')
                ->modalDescription(fn (): ?string => $this->confirmationText())
                ->schema(fn (): array => BulkPricePreview::hasLargeChange($this->preview) ? [Checkbox::make('confirm_large')->label(__('order_ops.bulk_price.confirm_large'))->accepted()] : [])
                ->action(fn (array $data) => $this->applyChange(($data['confirm_large'] ?? false) === true)),
            ...$this->sheetHeaderActions(),
        ];
    }

    private function authorizeAction(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can('bulk_update_prices'), 403);

        return $user;
    }

    /**
     * @return array{list<int>, string, int, bool, list<int>} products, mode, value, include overrides, option groups
     */
    private function input(bool $withChange = true): array
    {
        // A file export needs only the selection, so the change fields are not validated for it.
        $state = $withChange ? $this->form->getState() : ($this->data ?? []);
        $filled = static fn (string $key): bool => isset($state[$key]) && $state[$key] !== '';
        $productIds = app(BulkPriceScope::class)->productIds(
            $filled('category_id') ? (int) $state['category_id'] : null,
            $filled('brand') ? (string) $state['brand'] : null,
            $filled('tag') ? (string) $state['tag'] : null,
            $filled('supplier_id') ? (int) $state['supplier_id'] : null,
            array_values(array_map(intval(...), (array) ($state['product_ids'] ?? []))),
        );

        return [
            $productIds,
            $withChange ? (string) $state['mode'] : '',
            $withChange ? (int) $state['value'] : 0,
            (bool) ($state['include_overrides'] ?? false),
            array_values(array_map(intval(...), (array) ($state['option_group_ids'] ?? []))),
        ];
    }
}
