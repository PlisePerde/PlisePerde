<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\Appointment;

/**
 * What finishing one visit asks of the team (config/appointments.php `completion`); a kind without a row is held to the rules of
 * an installation.
 */
final readonly class CompletionRules
{
    /**
     * @param  list<string>  $photoPhases
     */
    private function __construct(public array $photoPhases, public bool $customerConfirmation, public bool $resultNote) {}

    public static function of(Appointment $appointment): self
    {
        $all = config()->array('appointments.completion');
        /** @var array{photo_phases: list<string>, customer_confirmation: bool, result_note: bool} $rules */
        $rules = $all[$appointment->kind] ?? $all['installation'];

        return new self($rules['photo_phases'], $rules['customer_confirmation'], $rules['result_note']);
    }
}
