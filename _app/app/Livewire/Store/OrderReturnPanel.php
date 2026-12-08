<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Returns\SubmitReturnRequest;
use App\Data\Returns\ReturnableLine;
use App\Data\Returns\ReturnSubmission;
use App\Enums\OrderStatus;
use App\Enums\ReturnContactChannel;
use App\Enums\ReturnReason;
use App\Exceptions\Returns\ReturnRequestException;
use App\Livewire\Concerns\GuardsOrderPanel;
use App\Livewire\Concerns\WithdrawsOnline;
use App\Models\Order;
use App\Rules\SafeUpload;
use App\Services\Returns\ReturnCustomerSteps;
use App\Services\Returns\ReturnEligibility;
use App\Services\Returns\ReturnOverview;
use App\Settings\ReturnSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use stdClass;

/**
 * Returns on the order page (IAD-13, IAD-14), for the member or the guest on the signed link: the same rules and Action as the
 * account page. Open requests show their status and the customer's own steps (reply, bank account, withdraw).
 */
final class OrderReturnPanel extends Component
{
    use GuardsOrderPanel;
    use WithdrawsOnline;
    use WithFileUploads;

    public bool $open = false;

    public string $reason = '';

    /** @var array<int|string, mixed> */
    public array $quantities = [];

    /** @var array<int|string, mixed> */
    public array $widths = [];

    /** @var array<int|string, mixed> */
    public array $heights = [];

    public string $description = '';

    public string $contactChannel = '';

    /** @var array<int, mixed> */
    public array $photos = [];

    /** @var array<string, string> publicId => reply text */
    public array $replies = [];

    /** @var array<string, string> publicId => carrier and tracking number */
    public array $proofs = [];

    /** @var array<string, string> */
    public array $holders = [];

    /** @var array<string, string> */
    public array $ibans = [];

    public function submit(): void
    {
        $order = $this->order();
        $this->validate([
            'reason' => ['required', Rule::enum(ReturnReason::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'contactChannel' => ['nullable', Rule::in(['', ...array_column(ReturnContactChannel::cases(), 'value')])],
            'photos' => ['array', 'max:'.app(ReturnSettings::class)->max_photos],
            'photos.*' => ['image', new SafeUpload],
        ], attributes: ['reason' => (string) __('returns.form.reason'), 'description' => (string) __('returns.form.description'), 'photos' => (string) __('returns.form.photos')]);

        if ($this->throttled('order-return')) {
            return;
        }

        $paths = array_values(array_filter(array_map(static fn (mixed $photo): ?string => $photo instanceof UploadedFile ? ($photo->store('returns/tmp', 'local') ?: null) : null, $this->photos)));
        $submission = ReturnSubmission::fromInput($this->reason, $this->quantities, $this->description, $paths, $this->contactChannel, $this->widths, $this->heights);

        if ($submission->quantities === []) {
            $this->fail((string) __('returns.form.select_line'));

            return;
        }

        try {
            app(SubmitReturnRequest::class)->handle($order, $submission, $order->user_id);
        } catch (ReturnRequestException $exception) {
            $this->fail($exception->userMessage());

            return;
        }

        $this->reset('open', 'reason', 'quantities', 'widths', 'heights', 'description', 'contactChannel', 'photos');
        $this->succeed((string) __('returns.form.created'));
    }

    public function reply(string $publicId): void
    {
        $this->validate(['replies.'.$publicId => ['required', 'string', 'max:2000']], attributes: ['replies.'.$publicId => (string) __('returns.page.reply_message')]);
        $this->step($publicId, fn (stdClass $return) => app(ReturnCustomerSteps::class)->reply((string) $return->public_id, $this->replies[$publicId], [], $this->order()->user_id), (string) __('returns.page.replied'));
    }

    public function sendProof(string $publicId): void
    {
        $this->validate(['proofs.'.$publicId => ['required', 'string', 'max:128']], attributes: ['proofs.'.$publicId => (string) __('consumer_rights.proof.reference')]);
        $this->step($publicId, fn (stdClass $return) => app(ReturnCustomerSteps::class)->proveShipment((string) $return->public_id, $this->proofs[$publicId]), (string) __('consumer_rights.proof.saved'));
    }

    public function saveAccount(string $publicId): void
    {
        $this->step($publicId, fn (stdClass $return) => app(ReturnCustomerSteps::class)->giveAccount((string) $return->public_id, $this->ibans[$publicId] ?? '', $this->holders[$publicId] ?? ''), (string) __('returns.page.iban_saved'));
    }

    public function withdrawRequest(string $publicId): void
    {
        $this->step($publicId, fn (stdClass $return) => app(ReturnCustomerSteps::class)->cancel((string) $return->public_id, $this->order()->user_id), (string) __('returns.page.cancelled'));
    }

    public function render(): View
    {
        $order = $this->order();
        $delivered = in_array($order->status->value, OrderStatus::receivedValues(), true);
        $lines = $delivered ? app(ReturnEligibility::class)->lines($order) : [];
        $reason = ReturnReason::tryFrom($this->reason);

        return view('livewire.store.order-return-panel', [
            'delivered' => $delivered,
            'requests' => $this->requests($order),
            'canRequest' => array_any($lines, static fn (ReturnableLine $line): bool => $line->available > 0 && ! $line->hasOpenRequest),
            'lines' => $lines,
            'selected' => $reason,
            'withdrawable' => $delivered ? $this->withdrawableLines() : [],
            'orderNumber' => $order->order_number,
            'orderEmail' => app(ReturnOverview::class)->contactEmail($order->id),
            // A withdrawal is offered only when some line may be withdrawn (IAD-02).
            'reasons' => collect(ReturnReason::cases())->filter(static fn (ReturnReason $candidate): bool => array_any($lines, static fn (ReturnableLine $line): bool => $line->accepts($candidate)))
                ->mapWithKeys(static fn (ReturnReason $candidate): array => [$candidate->value => (string) __('customer.returns.reasons.'.$candidate->value)])->all(),
            'channels' => collect(ReturnContactChannel::cases())->mapWithKeys(static fn (ReturnContactChannel $channel): array => [$channel->value => (string) __('returns.form.channels.'.$channel->value)])->all(),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function requests(Order $order): array
    {
        $steps = app(ReturnCustomerSteps::class);
        $overview = app(ReturnOverview::class);

        return array_values($overview->recentRows($order->id, 20)
            ->map(static fn (stdClass $return): array => ['id' => (string) $return->public_id, 'reason' => (string) __('customer.returns.reasons.'.$return->reason_code), 'can_cancel' => $steps->mayCancel($return), 'can_reply' => $steps->mayReply($return), 'can_account' => $steps->mayGiveAccount($return), 'can_prove' => $steps->mayProveShipment($return)] + $overview->for($return, app()->getLocale()))
            ->all());
    }

    /**
     * @param  callable(stdClass): void  $run
     */
    private function step(string $publicId, callable $run, string $success): void
    {
        if ($this->throttled('order-return')) {
            return;
        }

        $return = app(ReturnOverview::class)->rowOfOrder($publicId, $this->orderId);
        abort_if($return === null, 404);

        try {
            $run($return);
        } catch (ReturnRequestException $exception) {
            $this->fail($exception->userMessage());

            return;
        }

        $this->succeed($success);
    }
}
