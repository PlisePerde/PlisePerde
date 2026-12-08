@props(['steps', 'label', 'orientation' => 'horizontal', 'switchable' => false, 'compact' => false])

@php
    // Compact is the short row of a page header: it stays horizontal on a phone and wraps whole steps.
    $vertical = $orientation === 'vertical' && ! $compact;
    $states = ['complete', 'current', 'incomplete', 'invalid', 'disabled'];
@endphp

{{-- The step indicator (design-system.md §8): where the person is in a process of known length. It shows progress and does not navigate; the wizard steps and the checkout stages keep their own markup. On a narrow screen a horizontal indicator stacks, so no word is broken. The look of each state follows data-step-state; switchable draws every mark, for a script that moves the state. --}}
<ol aria-label="{{ $label }}" {{ $attributes->class(['step-indicator flex min-w-0', 'flex-col' => ! $compact, 'w-full flex-wrap gap-action' => $compact, 'w-full sm:flex-row' => ! $vertical && ! $compact]) }} data-progress-indicator="{{ $vertical ? 'vertical' : 'horizontal' }}">
    @foreach ($steps as $index => $step)
        @php($state = in_array($step['state'] ?? null, $states, true) ? $step['state'] : 'incomplete')
        <li @if ($state === 'current') aria-current="step" @endif data-step-state="{{ $state }}" @class(['step-item flex min-w-0 gap-action', 'border-s-4 ps-card' => ! $compact, 'flex-1 basis-24 border-t-4 pt-title-desc' => $compact, 'pb-action last:pb-0 sm:flex-1 sm:flex-col sm:border-s-0 sm:border-t-4 sm:pb-0 sm:ps-0 sm:pt-action' => ! $vertical && ! $compact, 'pb-stack last:pb-0' => $vertical])>
            <span class="step-text flex min-w-0 items-start gap-title-desc">
                <span class="step-marker type-data inline-flex size-6 shrink-0 items-center justify-center border">
                    @if ($switchable || $state === 'complete')
                        <x-store.icon name="check" size="xs" data-mark="complete" />
                    @endif
                    @if ($switchable || $state === 'invalid')
                        <x-store.icon name="exclamation-triangle" size="xs" data-mark="invalid" />
                    @endif
                    @if ($switchable || ! in_array($state, ['complete', 'invalid'], true))
                        <span data-mark="number">{{ $index + 1 }}</span>
                    @endif
                </span>
                <span class="type-body min-w-0 text-current">
                    <span class="block break-words">{{ $step['label'] }}</span>
                    <span class="sr-only" data-step-text>{{ __('overlays.steps.'.$state) }}</span>
                    @if (($step['description'] ?? null) !== null)
                        <span class="type-caption block break-words">{{ $step['description'] }}</span>
                    @endif
                </span>
            </span>
        </li>
    @endforeach
</ol>
