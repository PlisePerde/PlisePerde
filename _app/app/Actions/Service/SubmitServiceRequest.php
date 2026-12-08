<?php

declare(strict_types=1);

namespace App\Actions\Service;

use App\Data\Service\ServiceSubmission;
use App\Exceptions\Service\ServiceRequestException;
use App\Models\Order;
use App\Services\Returns\ReturnPhotos;
use App\Services\Service\ServiceRequestWorkflow;
use App\Services\Service\ServiceVideos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Both customer entrances of a service request (the account page and the order page the warranty QR opens, IAD-69): the request,
 * then its photos (re-encoded) and videos kept on the private disk (IAD-71). A refused video never loses the request; the caller
 * is told with the returned warning.
 */
final readonly class SubmitServiceRequest
{
    public function __construct(private CreateServiceRequest $create, private ReturnPhotos $photos, private ServiceVideos $videos, private ServiceRequestWorkflow $workflow) {}

    /**
     * @return array{public_id: string, warning: string|null}
     *
     * @throws ServiceRequestException
     */
    public function handle(Order $order, ServiceSubmission $input, ?string $contactEmail, ?int $userId): array
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($order, $input, $contactEmail, $userId, &$stored): array {
                $publicId = $this->create->handle($order, $input->orderItemId, $input->faultType, $input->description, count($input->photos), $input->contactName, $input->contactPhone, $contactEmail, $userId, count($input->videos));
                $stored = $this->photos->store($publicId, $input->photos, 'service');
                $warning = null;

                try {
                    $stored = [...$stored, ...$this->videos->store($publicId, $input->videos)];
                } catch (ServiceRequestException $exception) {
                    $warning = $exception->userMessage();
                }

                $this->workflow->attachPhotos($publicId, $stored);

                return ['public_id' => $publicId, 'warning' => $warning];
            });
        } catch (Throwable $exception) {
            // The rollback removes the records but not the files already written: delete them so no orphan stays on the disk.
            Storage::disk('local')->delete($stored);

            throw $exception;
        }
    }
}
