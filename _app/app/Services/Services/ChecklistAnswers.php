<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Exceptions\Services\AppointmentException;

/**
 * What the crew answered on one visit's checklist (AO-03): the ticked items and the ones that do not apply, each of those with its
 * reason. A mandatory item must be done or ruled out with a reason.
 */
final readonly class ChecklistAnswers
{
    public const int REASON_MAX_LENGTH = 300;

    /**
     * @param  list<array{id: int, label: string, mandatory: bool}>  $items  the checklist of the visit
     * @param  list<int>  $done
     * @param  array<int, string>  $notApplicable  item id => reason
     * @return list<array{id: int, label: string, mandatory: bool, checked: bool, not_applicable: bool, reason: string|null}>
     *
     * @throws AppointmentException
     */
    public function snapshot(array $items, array $done, array $notApplicable): array
    {
        $snapshot = [];

        foreach ($items as $item) {
            $ruledOut = array_key_exists($item['id'], $notApplicable);
            $reason = $ruledOut ? trim($notApplicable[$item['id']]) : null;

            if ($reason === '' || ($reason !== null && mb_strlen($reason) > self::REASON_MAX_LENGTH)) {
                throw AppointmentException::notApplicableNeedsReason();
            }

            $checked = ! $ruledOut && in_array($item['id'], $done, true);

            if ($item['mandatory'] && ! $checked && ! $ruledOut) {
                throw AppointmentException::checklistIncomplete();
            }

            $snapshot[] = ['id' => $item['id'], 'label' => $item['label'], 'mandatory' => $item['mandatory'], 'checked' => $checked, 'not_applicable' => $ruledOut, 'reason' => $reason];
        }

        return $snapshot;
    }
}
