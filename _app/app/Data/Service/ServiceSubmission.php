<?php

declare(strict_types=1);

namespace App\Data\Service;

/**
 * What a customer sends from either service form.
 */
final readonly class ServiceSubmission
{
    /**
     * @param  list<string>  $photos  temporary paths on the private disk
     * @param  list<string>  $videos  temporary paths on the private disk
     */
    public function __construct(public int $orderItemId, public string $faultType, public string $description, public string $contactName, public string $contactPhone, public array $photos = [], public array $videos = []) {}
}
