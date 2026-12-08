<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers\Pages;

use App\Enums\UserStatus;
use App\Filament\Resources\Customers\Actions\RecordConsentAction;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Customers\AccountStatus;
use App\Services\Customers\CustomerGroups;
use App\Services\Customers\CustomerNotes;
use App\Services\Identity\PasswordResetLinks;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

/**
 * The 360 view; each opening is written to the audit log after the authorization check (KVG-26).
 */
final class ViewCustomer extends ViewRecord
{
    #[\Override]
    protected static string $resource = CustomerResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $customer = $this->getRecord();
        assert($customer instanceof Customer);
        app(AuditLogger::class)->record('customer', 'viewed_360', 'Customer 360 opened', ['customer' => $customer->public_id], $customer);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            RecordConsentAction::make(),
            Action::make('add_note')->label(__('admin_customer.add_note'))
                ->visible(static fn (): bool => (bool) Auth::user()?->can('update', Customer::class) && Auth::user()->can('view_personal_data'))
                ->schema([Textarea::make('body')->label(__('admin_customer.note_body'))->required()->maxLength(CustomerNotes::MAX_LENGTH)])
                ->action(function (array $data): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $actor->can('update', $this->getRecord()) && $actor->can('view_personal_data'), 403);
                    $customer = $this->getRecord();
                    assert($customer instanceof Customer);
                    app(CustomerNotes::class)->add($customer, (string) $data['body'], $actor);

                    Notification::make()->success()->title(__('admin_customer.note_added'))->send();
                }),
            Action::make('assign_group')->label(__('admin.groups.assign'))
                ->visible(static fn (): bool => (bool) Auth::user()?->can('update', Customer::class))
                ->fillForm(fn (): array => ['customer_group_id' => User::query()->whereKey($this->getRecord()->getKey())->value('customer_group_id')])
                ->schema([Select::make('customer_group_id')->label(__('admin.groups.title'))->placeholder(__('admin.groups.none'))->options(static fn (): array => CustomerGroup::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())])
                ->action(function (array $data): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $actor->can('update', $this->getRecord()), 403);

                    $user = User::query()->whereKey($this->getRecord()->getKey())->firstOrFail();
                    $group = isset($data['customer_group_id']) ? CustomerGroup::query()->where('is_active', true)->whereKey($data['customer_group_id'])->firstOrFail() : null;
                    app(CustomerGroups::class)->assign($user, $group, $actor);

                    Notification::make()->success()->title(__('admin.groups.assigned'))->send();
                }),
            // MUS-91: staff never see or set a customer's password; they only send the owner a single-use link.
            Action::make('send_reset_link')->label(__('admin_customer.reset_link'))->color('gray')
                ->visible(fn (): bool => $this->mayManageAccount() && $this->account()->status === UserStatus::Active->value)
                ->requiresConfirmation()->modalDescription(__('admin_customer.reset_link_help'))
                ->action(function (): void {
                    $actor = $this->actingStaff();
                    $user = $this->account();
                    $sent = app(PasswordResetLinks::class)->send($user);

                    if ($sent) {
                        app(AuditLogger::class)->record('customer', 'reset_link_sent', 'reset_link_sent', ['customer' => $user->public_id], $user, $actor);
                    }

                    Notification::make()->{$sent ? 'success' : 'danger'}()->title(__('admin_customer.'.($sent ? 'reset_link_sent' : 'reset_link_failed')))->send();
                }),
            Action::make('suspend')->label(__('admin_customer.suspend'))->color('danger')
                ->visible(fn (): bool => $this->mayManageAccount() && $this->account()->status === UserStatus::Active->value)
                ->requiresConfirmation()->modalDescription(__('admin_customer.suspend_help'))
                ->action(function (): void {
                    $actor = $this->actingStaff();

                    if (app(AccountStatus::class)->suspend($this->account(), $actor)) {
                        $this->getRecord()->refresh();
                        Notification::make()->success()->title(__('admin_customer.suspended'))->send();
                    }
                }),
            Action::make('reactivate')->label(__('admin_customer.reactivate'))->color('gray')
                ->visible(fn (): bool => $this->mayManageAccount() && $this->account()->status === UserStatus::Suspended->value)
                ->requiresConfirmation()
                ->action(function (): void {
                    $actor = $this->actingStaff();

                    if (app(AccountStatus::class)->reactivate($this->account(), $actor)) {
                        $this->getRecord()->refresh();
                        Notification::make()->success()->title(__('admin_customer.reactivated'))->send();
                    }
                }),
        ];
    }

    private function mayManageAccount(): bool
    {
        return (bool) Auth::user()?->can('update', $this->getRecord());
    }

    private function actingStaff(): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('update', $this->getRecord()), 403);

        return $actor;
    }

    private function account(): User
    {
        return User::query()->whereKey($this->getRecord()->getKey())->firstOrFail();
    }
}
