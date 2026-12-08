<?php

declare(strict_types=1);

namespace App\Services\Maintenance;

use App\Services\Errors\ErrorContact;
use App\Services\Errors\MaintenanceNotice;
use App\Services\Routing\CustomerPanelPaths;
use App\Settings\GeneralSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Everything the maintenance page shows, read from settings and safe when the database cannot be reached (DPL-12):
 * brand, the admin's message, the announced return time, the wait until the next try and the contact details.
 */
final readonly class MaintenancePage
{
    private const int SECONDS_PER_MINUTE = 60;

    /**
     * Carbon's localized "date and time" pattern, e.g. "27 Kasım 2026 14:30".
     */
    private const string RETURN_FORMAT = 'LLL';

    public function __construct(private MaintenanceNotice $notice, private ErrorContact $contact) {}

    /**
     * @return array{brand: string, message: string|null, return_at: string|null, return_at_iso: string|null, retry_minutes: int, contact: array{phone_display: string, phone_e164: string, whatsapp_e164: string, email: string}|null, sign_in_path: string}
     */
    public function resolve(string $locale, ?Throwable $exception = null): array
    {
        $notice = $this->notice->resolve($locale);
        $returnAt = $this->returnTime($notice['expected_return_at']);
        $returnAt?->locale($locale);

        return [
            'brand' => (string) rescue(static fn (): string => app(GeneralSettings::class)->brand_name, config()->string('app.name'), false),
            'message' => $notice['message'] === '' ? null : $notice['message'],
            'return_at' => $returnAt?->isoFormat(self::RETURN_FORMAT),
            'return_at_iso' => $returnAt?->toIso8601String(),
            'retry_minutes' => max(1, (int) ceil($this->retrySeconds($exception) / self::SECONDS_PER_MINUTE)),
            'contact' => $this->contact->resolve(),
            'sign_in_path' => app(CustomerPanelPaths::class)->signIn(),
        ];
    }

    /**
     * The announced return in the shop's timezone; null when none is set, it cannot be read or it has passed.
     */
    private function returnTime(?string $at): ?CarbonInterface
    {
        if ($at === null || $at === '') {
            return null;
        }

        try {
            $time = ReturnMoment::parse($at);
        } catch (Throwable) {
            return null;
        }

        return $time->isFuture() ? $time : null;
    }

    private function retrySeconds(?Throwable $exception): int
    {
        $header = $exception instanceof HttpExceptionInterface ? ($exception->getHeaders()['Retry-After'] ?? null) : null;

        return is_numeric($header) ? (int) $header : $this->notice->retryAfterSeconds();
    }
}
