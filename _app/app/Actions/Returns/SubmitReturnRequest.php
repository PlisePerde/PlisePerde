<?php

declare(strict_types=1);

namespace App\Actions\Returns;

use App\Data\Returns\ReturnSubmission;
use App\Enums\ReturnFileKind;
use App\Models\Order;
use App\Services\Returns\ReturnFiles;
use Illuminate\Support\Facades\DB;

/**
 * Both customer entrances of a return (IAD-13): the request through CreateReturnRequest, then its photos kept on the private
 * disk. The caller has proved the order is the customer's.
 */
final readonly class SubmitReturnRequest
{
    public function __construct(private CreateReturnRequest $create, private ReturnFiles $files) {}

    /**
     * @return string public id of the request
     */
    public function handle(Order $order, ReturnSubmission $submission, ?int $userId): string
    {
        // One unit: a refused photo takes the request back with it, so the customer's retry does not open a second one.
        return DB::transaction(function () use ($order, $submission, $userId): string {
            $publicId = $this->create->handle($order, $submission->reason, $submission->quantities, $submission->description, count($submission->photos), $userId, $submission->contactChannel, $submission->measurements);
            $this->files->attach($publicId, ReturnFileKind::Photo, $submission->photos, $userId);

            return $publicId;
        });
    }
}
