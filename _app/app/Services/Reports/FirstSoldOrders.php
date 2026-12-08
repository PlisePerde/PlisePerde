<?php

declare(strict_types=1);

namespace App\Services\Reports;

/**
 * The earliest sold order id per buyer, looked up in bulk for the campaign report: by account, else by contact e-mail.
 */
final readonly class FirstSoldOrders
{
    /**
     * @param  array<int|string, int|string>  $byUser  user id => earliest sold order id
     * @param  array<int|string, int|string>  $byEmail  lower-case e-mail => earliest sold order id
     * @param  array<int|string, string>  $emailByOrder  order id => lower-case contact e-mail
     */
    public function __construct(private array $byUser, private array $byEmail, private array $emailByOrder) {}

    /**
     * @return bool|null null when the buyer cannot be identified
     */
    public function isNew(int $orderId, ?int $userId): ?bool
    {
        if ($userId !== null) {
            return ! $this->earlier($this->byUser[$userId] ?? null, $orderId);
        }

        $email = $this->emailByOrder[$orderId] ?? '';

        if ($email === '') {
            return null;
        }

        return ! $this->earlier($this->byEmail[$email] ?? null, $orderId);
    }

    private function earlier(int|string|null $firstId, int $orderId): bool
    {
        return $firstId !== null && (int) $firstId < $orderId;
    }
}
