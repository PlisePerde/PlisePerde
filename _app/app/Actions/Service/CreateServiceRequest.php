<?php

declare(strict_types=1);

namespace App\Actions\Service;

use App\Enums\OrderStatus;
use App\Enums\ServiceRequestStatus;
use App\Exceptions\Service\ServiceRequestException;
use App\Models\Order;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Notifications\CustomerNotices;
use App\Services\Notifications\TeamEventAlerts;
use App\Services\Service\ServiceRequestWorkflow;
use App\Services\Service\WarrantyCoverage;
use App\Settings\ReturnSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a service request for one line of the member's own delivered order (IAD-69, IAD-70, IAD-71). The warranty
 * result is only suggested here (IAD-72). Photo files are stored by the caller after the request exists.
 */
final readonly class CreateServiceRequest
{
    /** The kinds of fault a customer can pick; the page offers exactly these and the warranty suggestion reads them. */
    public const array FAULT_TYPES = ['motor_not_working', 'remote_control', 'mechanism', 'fabric', 'installation', 'other'];

    public function __construct(private ReturnSettings $settings, private WarrantyCoverage $coverage, private ServiceRequestWorkflow $workflow, private PhoneNormalizer $phones, private CustomerNotices $notices, private TeamEventAlerts $teamAlerts) {}

    /**
     * @return string the public id of the new request
     *
     * @throws ServiceRequestException
     */
    public function handle(Order $order, int $orderItemId, string $faultType, string $description, int $photoCount, string $contactName, string $contactPhone, ?string $contactEmail, ?int $userId, int $videoCount = 0): string
    {
        if ($order->user_id !== $userId) {
            throw ServiceRequestException::notYourOrder();
        }

        if (! in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            throw ServiceRequestException::orderNotDelivered();
        }

        if (! DB::table('order_items')->where('order_id', $order->id)->where('id', $orderItemId)->exists()) {
            throw ServiceRequestException::notPurchased();
        }

        if (! in_array($faultType, self::FAULT_TYPES, true)) {
            throw ServiceRequestException::invalidFault();
        }

        if ($photoCount + $videoCount < 1) {
            throw ServiceRequestException::photoRequired();
        }

        if ($photoCount > $this->settings->max_photos) {
            throw ServiceRequestException::tooManyPhotos($this->settings->max_photos);
        }

        if (mb_strlen(trim($description)) < $this->settings->min_description_chars) {
            throw ServiceRequestException::descriptionTooShort($this->settings->min_description_chars);
        }

        $publicId = Str::upper((string) Str::ulid());

        $warrantyResult = $this->coverage->suggest($order, $orderItemId, $faultType);

        DB::table('service_requests')->insert([
            'public_id' => $publicId, 'warranty_registration_id' => $this->coverage->registrationId($orderItemId, $faultType), 'user_id' => $userId, 'order_id' => $order->id, 'order_item_id' => $orderItemId,
            'contact_name' => trim($contactName), 'contact_phone' => $this->phones->toE164($contactPhone) ?? trim($contactPhone), 'contact_email' => $contactEmail === null ? null : trim($contactEmail),
            'fault_type_key' => $faultType, 'description' => trim($description),
            'warranty_result' => $warrantyResult, 'status' => ServiceRequestStatus::Submitted->value,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->workflow->recordOpened($publicId, $userId);
        $this->notices->serviceRequestStatus($publicId, ServiceRequestStatus::Submitted->value);
        $this->teamAlerts->serviceRequested($publicId);

        return $publicId;
    }
}
