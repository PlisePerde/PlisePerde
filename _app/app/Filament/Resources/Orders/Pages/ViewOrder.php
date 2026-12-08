<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Concerns\AuditsPageView;
use App\Filament\Resources\Orders\Actions\AfterSalesActions;
use App\Filament\Resources\Orders\Actions\CancellationActions;
use App\Filament\Resources\Orders\Actions\CannotFulfilNoticeAction;
use App\Filament\Resources\Orders\Actions\ChangeStatusAction;
use App\Filament\Resources\Orders\Actions\CollectBalanceAction;
use App\Filament\Resources\Orders\Actions\CorrectDeliveryAddressAction;
use App\Filament\Resources\Orders\Actions\FulfilmentActions;
use App\Filament\Resources\Orders\Actions\OrderDocumentActions;
use App\Filament\Resources\Orders\Actions\PaymentLinkAction;
use App\Filament\Resources\Orders\Actions\PlanningActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Orders\OrderPanelAddress;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Order detail. The infolist lives on OrderResource and hides prices and personal data on the server for roles that
 * may not see them (ROL-02, ROL-05). The order actions live in
 * Orders/Actions; each one re-checks permission inside its body, because visibility is not authorization.
 */
final class ViewOrder extends ViewRecord
{
    use AuditsPageView;

    #[\Override]
    protected static string $resource = OrderResource::class;

    private bool $orderRefreshed = false;

    /**
     * An old `public_id` address (bookmarks, e-mails) moves to the number address once access is checked, so nothing about
     * an order a person may not see is revealed by the redirect (CK-008).
     */
    #[Unexposed]
    public function mount(int|string $record): void
    {
        parent::mount($record);

        $canonical = app(OrderPanelAddress::class)->slugOf($this->orderModel());

        if ((string) $record !== $canonical) {
            $this->redirect(OrderResource::getUrl('view', ['record' => $this->orderModel()]), navigate: false);
        }
    }

    public function getTitle(): string
    {
        return __('admin.orders.view_title', ['number' => $this->orderModel()->order_number]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addInternalNote')
                ->label(__('admin.orders.add_internal_note'))
                ->color('gray')
                ->visible(static fn (): bool => (bool) Auth::user()?->can('change_order_status'))
                ->schema([Textarea::make('body')->label(__('admin.orders.internal_note'))->helperText(__('admin.orders.internal_note_help'))->required()->maxLength(2000)])
                ->action(function (array $data): void {
                    $actor = Auth::user();
                    $order = $this->orderModel();

                    abort_unless($actor instanceof User && $actor->can('change_order_status') && $actor->can('view', $order), 403);

                    $order->notes()->create(['author_user_id' => $actor->id, 'visibility' => OrderNote::INTERNAL, 'body' => (string) $data['body'], 'created_at' => now()]);
                    app(AuditLogger::class)->record('orders', 'note_added', 'Internal order note added', ['order' => $order->public_id], $order);
                    Notification::make()->title(__('admin.orders.internal_note_added'))->success()->send();
                }),
            ChangeStatusAction::make($this),
            PaymentLinkAction::make($this),
            CollectBalanceAction::make($this),
            $this->group('documents', Heroicon::OutlinedDocumentText, OrderDocumentActions::make($this)),
            $this->group('delivery', Heroicon::OutlinedTruck, [...FulfilmentActions::make($this), ...PlanningActions::make($this), CorrectDeliveryAddressAction::make($this)]),
            $this->group('after_sales', Heroicon::OutlinedArrowUturnLeft, [CannotFulfilNoticeAction::make($this), ...CancellationActions::make($this), ...AfterSalesActions::make($this)]),
        ];
    }

    /**
     * A menu of related steps, so the header stays one line; it is hidden when none of its steps is open to the viewer.
     *
     * @param  array<int, Action>  $actions
     */
    private function group(string $name, Heroicon $icon, array $actions): ActionGroup
    {
        return ActionGroup::make($actions)->label(__('order_ops.header.'.$name))->icon($icon)->button()->color('gray');
    }

    /**
     * The order as the database has it right now. Refreshed once per request (title, visibility, schema and the action all read it):
     * a Livewire request rebuilds the component, so a stale status from an earlier request is never acted on.
     */
    public function orderModel(): Order
    {
        $record = $this->getRecord();
        assert($record instanceof Order);

        if (! $this->orderRefreshed) {
            $record->refresh();
            $this->orderRefreshed = true;
        }

        return $record;
    }

    /**
     * After an action changed the order, the next read comes from the database again.
     */
    public function forgetOrder(): void
    {
        // The infolist reads the record itself (status, promised date), so it is reloaded at once.
        $this->getRecord()->refresh();
        $this->orderRefreshed = false;
        $this->refreshFormData(['status']);
    }

    protected function auditLogName(): string
    {
        return 'orders';
    }
}
