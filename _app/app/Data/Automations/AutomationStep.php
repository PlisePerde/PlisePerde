<?php

declare(strict_types=1);

namespace App\Data\Automations;

/**
 * One planned send of an automation: who gets which template on which channel. The dedupe key makes it happen once (OTM-04).
 */
final readonly class AutomationStep
{
    public function __construct(
        public string $dedupeKey,
        public int $stepNo,
        public string $channel,
        public string $templateKey,
        public string $recipient,
        public string $recipientKey,
        public string $locale,
        public string $subjectKey,
        public int $orderId,
        public ?int $userId = null,
        public ?string $timezone = null,
    ) {}
}
