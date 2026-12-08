<?php

declare(strict_types=1);

namespace App\Services\Dealers;

use App\Mail\DealerApplicationMail;
use App\Models\DealerApplication;
use App\Services\Identity\EmailKey;
use App\Services\Notifications\TeamEventAlerts;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Keeps a dealer application sent through the public form and acknowledges it (B2B-05, B2B-49).
 */
final readonly class DealerApplications
{
    public function __construct(private TeamEventAlerts $alerts) {}

    /**
     * @param  array{company_name: string, contact_name: string, email: string, phone: string, tax_number: string|null, city: string|null, message: string|null, locale: string}  $data
     */
    public function submit(array $data): DealerApplication
    {
        $application = new DealerApplication([...$data, 'email' => EmailKey::of($data['email']), 'status' => 'new', 'received_at' => now()]);
        $application->save();
        $this->alerts->dealerApplicationReceived($application);

        // The application is already kept; a mail server that is down must not turn a stored application into an error page.
        try {
            Mail::to($application->email)->send(new DealerApplicationMail($application->locale, 'received', $application->contact_name, null));
        } catch (Throwable $exception) {
            report($exception);
        }

        return $application;
    }
}
