<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * Phone step numbers of the product wizard's option groups: each group is its own step, except groups configured to share
 * one (`wizard.shared_steps`) when they follow each other. Step 0 is the size step.
 */
final class WizardSteps
{
    /**
     * @param  list<array{id: int, code: string}>  $groups  the visible groups in page order
     * @return array{0: array<int, int>, 1: int} group id => step number, and how many group steps there are
     */
    public function numbers(array $groups): array
    {
        $shared = config()->array('wizard.shared_steps');
        $numbers = [];
        $step = 0;
        $previous = null;

        foreach ($groups as $group) {
            if ($previous === null || ! $this->share($shared, $previous, $group['code'])) {
                $step++;
            }

            $numbers[$group['id']] = $step;
            $previous = $group['code'];
        }

        return [$numbers, $step];
    }

    /**
     * @param  array<array-key, mixed>  $shared
     */
    private function share(array $shared, string $first, string $second): bool
    {
        return array_any($shared, fn ($set): bool => is_array($set) && in_array($first, $set, true) && in_array($second, $set, true));
    }
}
