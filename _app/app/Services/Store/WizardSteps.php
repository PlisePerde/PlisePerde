<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * Step numbers of the product wizard's option groups: each group is its own step, except a group set in the panel to share the
 * step of the group before it ("shares_step_with_previous"). Step 0 is the size step.
 */
final class WizardSteps
{
    /**
     * @param  list<array{id: int, shares_previous: bool}>  $groups  the visible groups in page order
     * @return array{0: array<int, int>, 1: int} group id => step number, and how many group steps there are
     */
    public function numbers(array $groups): array
    {
        $numbers = [];
        $step = 0;

        foreach ($groups as $index => $group) {
            if ($index === 0 || ! $group['shares_previous']) {
                $step++;
            }

            $numbers[$group['id']] = $step;
        }

        return [$numbers, $step];
    }
}
