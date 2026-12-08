<?php

declare(strict_types=1);

namespace App\Exceptions\Services;

use RuntimeException;

final class AppointmentException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function outsideServiceArea(): self
    {
        return new self('The address is outside the service area.', 'outside_service_area');
    }

    public static function notYours(): self
    {
        return new self('The appointment belongs to another member.', 'not_yours');
    }

    public static function orderNotPacked(): self
    {
        return new self('An installation is scheduled only after the order is packed (URT-32).', 'order_not_packed');
    }

    public static function invalidDate(): self
    {
        return new self('The preferred date is not a real calendar day.', 'invalid_date');
    }

    public static function invalidSlot(string $slot): self
    {
        return new self("The preferred slot [{$slot}] does not exist.", 'invalid_slot');
    }

    public static function kindUnavailable(string $kind): self
    {
        return new self("The appointment kind [{$kind}] is switched off.", 'kind_unavailable');
    }

    public static function dateTooSoon(): self
    {
        return new self('The preferred date is earlier than the lead time allows.', 'date_too_soon');
    }

    public static function dateTooFar(): self
    {
        return new self('The preferred date is further ahead than visits can be asked for.', 'date_too_far');
    }

    public static function travelGap(): self
    {
        return new self('The team has too little time between this visit and another one.', 'travel_gap');
    }

    public static function teamWithoutMembers(): self
    {
        return new self('The team has no active member who could carry out the visit.', 'team_without_members');
    }

    /** The refusals a staff member may pass by writing why (HZM-18). */
    public const array OVERRIDABLE = ['team_busy', 'travel_gap', 'team_without_members', 'outside_working_hours', 'order_not_packed', 'team_outside_area'];

    public static function transitionNotAllowed(string $from, string $to): self
    {
        return new self("An appointment cannot go from [{$from}] to [{$to}].", 'transition_not_allowed');
    }

    public static function reasonRequired(): self
    {
        return new self('This change needs a reason.', 'reason_required');
    }

    public static function teamOutsideArea(): self
    {
        return new self('The team does not serve the district of the visit.', 'team_outside_area');
    }

    public static function teamBusy(): self
    {
        return new self('The team has no free capacity or overlaps another appointment.', 'team_busy');
    }

    public static function teamRequired(): self
    {
        return new self('A confirmed appointment needs a team and a time.', 'team_required');
    }

    public static function tooLateToCancel(): self
    {
        return new self('The cancellation window has closed.', 'too_late_to_cancel');
    }

    public static function changedMeanwhile(): self
    {
        return new self('The appointment was changed by someone else.', 'changed_meanwhile');
    }

    public static function photosMissing(): self
    {
        return new self('Before and after photos are missing.', 'photos_missing');
    }

    public static function checklistIncomplete(): self
    {
        return new self('A mandatory checklist item is not checked.', 'checklist_incomplete');
    }

    public static function notApplicableNeedsReason(): self
    {
        return new self('A checklist item marked as not applicable needs a short reason.', 'not_applicable_needs_reason');
    }

    public static function resultNoteRequired(): self
    {
        return new self('This visit needs a written result.', 'result_note_required');
    }

    public static function confirmationInvalid(): self
    {
        return new self('The customer confirmation is missing or wrong.', 'confirmation_invalid');
    }

    public static function orderNotReady(): self
    {
        return new self('The order is not ready for delivery.', 'order_not_ready');
    }

    public static function imageInvalid(): self
    {
        return new self('The file is not an accepted photo.', 'image_invalid');
    }

    public static function shopClosed(): self
    {
        return new self('The shop and its teams do not work on that day or at that time.', 'shop_closed');
    }

    public static function outsideWorkingHours(): self
    {
        return new self('The visit is outside the working hours or on a holiday.', 'outside_working_hours');
    }

    public static function orderRequired(): self
    {
        return new self('An "order placed" result names the order.', 'order_required');
    }

    public static function smsNotPossible(): self
    {
        return new self('The phone cannot receive a text message.', 'sms_not_possible');
    }

    public static function tooEarlyToStart(): self
    {
        return new self('The visit cannot be started before its planned day.', 'too_early_to_start');
    }

    public static function notInProgress(): self
    {
        return new self('The visit has not been started.', 'not_in_progress');
    }
}
