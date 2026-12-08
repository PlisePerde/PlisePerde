<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Service\CreateServiceRequest;
use App\Actions\Service\SubmitServiceRequest;
use App\Data\Service\ServiceSubmission;
use App\Enums\OrderStatus;
use App\Exceptions\Service\ServiceRequestException;
use App\Livewire\Concerns\GuardsOrderPanel;
use App\Rules\SafeUpload;
use App\Services\Service\OrderServiceRequests;
use App\Services\Service\ServicePaidWork;
use App\Services\Service\ServiceRequestWorkflow;
use App\Services\Service\ServiceVideos;
use App\Settings\ReturnSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Service requests on the order page, which the warranty certificate's QR opens (IAD-69): for the member or the guest on the
 * signed link. Existing requests show their status and the shop's messages (never internal notes, IAD-76), take replies and the
 * answer to a paid-work offer (IAD-74).
 */
final class OrderServicePanel extends Component
{
    use GuardsOrderPanel;
    use WithFileUploads;

    public bool $open = false;

    public string $line = '';

    public string $fault = '';

    public string $description = '';

    public string $contactName = '';

    public string $contactPhone = '';

    /** @var array<int, mixed> */
    public array $photos = [];

    /** @var array<int, mixed> */
    public array $videos = [];

    /** @var array<string, string> */
    public array $replies = [];

    public function start(): void
    {
        ['name' => $this->contactName, 'phone' => $this->contactPhone] = app(OrderServiceRequests::class)->contact($this->orderId);
        $this->open = true;
    }

    public function submit(): void
    {
        $this->validate([
            'line' => ['required', 'integer'],
            'fault' => ['required', Rule::in(CreateServiceRequest::FAULT_TYPES)],
            'description' => ['required', 'string', 'max:2000'],
            'contactName' => ['required', 'string', 'max:200'],
            'contactPhone' => ['required', 'string', 'max:32'],
            'photos' => ['array', 'max:'.app(ReturnSettings::class)->max_photos],
            'photos.*' => ['image', new SafeUpload],
            'videos' => ['array', 'max:2'],
            'videos.*' => ['file', 'max:'.app(ServiceVideos::class)->limitKilobytes()],
        ], attributes: collect(['line', 'fault', 'description', 'photos', 'videos'])->mapWithKeys(static fn (string $field): array => [$field => (string) __('returns.service_panel.'.($field === 'videos' ? 'photos' : $field))])->all()
            + ['contactName' => (string) __('returns.service_panel.contact_name'), 'contactPhone' => (string) __('returns.service_panel.contact_phone')]);

        if ($this->throttled('order-service')) {
            return;
        }

        $order = $this->order();
        $submission = new ServiceSubmission((int) $this->line, $this->fault, $this->description, $this->contactName, $this->contactPhone, $this->stored($this->photos), $this->stored($this->videos));

        try {
            $result = app(SubmitServiceRequest::class)->handle($order, $submission, app(OrderServiceRequests::class)->contactEmail($order->id), $order->user_id);
        } catch (ServiceRequestException $exception) {
            $this->fail($exception->userMessage());

            return;
        }

        $this->reset('open', 'line', 'fault', 'description', 'photos', 'videos');
        $this->succeed($result['warning'] ?? (string) __('returns.service_panel.created'));
    }

    public function reply(string $publicId): void
    {
        $this->validate(['replies.'.$publicId => ['required', 'string', 'max:2000']], attributes: ['replies.'.$publicId => (string) __('returns.page.reply_message')]);
        $this->step($publicId, fn () => app(ServiceRequestWorkflow::class)->addMessage($publicId, trim($this->replies[$publicId]), $this->order()->user_id, true), (string) __('returns.page.replied'));
        unset($this->replies[$publicId]);
    }

    public function answerPaidWork(string $publicId, bool $approved): void
    {
        $this->step($publicId, fn () => app(ServicePaidWork::class)->decide($publicId, $approved, 'customer', $this->order()->user_id), (string) __('returns.paid_work.'.($approved ? 'approved' : 'declined')));
    }

    public function render(): View
    {
        $order = $this->order();
        $delivered = in_array($order->status->value, OrderStatus::receivedValues(), true);

        return view('livewire.store.order-service-panel', [
            'delivered' => $delivered,
            'requests' => app(OrderServiceRequests::class)->recent($this->orderId),
            'lines' => $delivered ? app(OrderServiceRequests::class)->lineTitles($order->id) : [],
            'faults' => collect(CreateServiceRequest::FAULT_TYPES)->mapWithKeys(static fn (string $fault): array => [$fault => (string) __('customer.service.faults.'.$fault)])->all(),
        ]);
    }

    /**
     * @param  array<int, mixed>  $files
     * @return list<string>
     */
    private function stored(array $files): array
    {
        return array_values(array_filter(array_map(static fn (mixed $file): ?string => $file instanceof UploadedFile ? ($file->store('service/tmp', 'local') ?: null) : null, $files)));
    }

    private function step(string $publicId, callable $run, string $success): void
    {
        if ($this->throttled('order-service')) {
            return;
        }

        abort_unless(app(OrderServiceRequests::class)->belongsToOrder($publicId, $this->orderId), 404);

        try {
            $run();
        } catch (ServiceRequestException $exception) {
            $this->fail($exception->userMessage());

            return;
        }

        $this->succeed($success);
    }
}
