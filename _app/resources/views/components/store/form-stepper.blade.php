@props(['steps', 'label', 'review' => true, 'submitLabel' => null, 'confirmed' => false, 'confirmedText' => null])

@php
    $total = count($steps) + ($review ? 1 : 0);
    $navSteps = [...array_map(static fn (array $step): array => ['label' => $step['label'], 'description' => $step['description'] ?? null], $steps), ...($review ? [['label' => __('fields.stepper.review')]] : [])];
    $statesFor = static fn (int $current): array => array_map(
        static fn (array $step, int $index): array => $step + ['state' => $index < $current ? 'complete' : ($index === $current ? 'current' : 'incomplete')],
        $navSteps,
        array_keys($navSteps),
    );
    $config = [
        'steps' => array_map(static fn (array $step): array => ['key' => $step['key'], 'label' => $step['label']], $steps),
        'review' => $review,
        'messages' => [
            'status' => __('fields.stepper.status', ['current' => ':current', 'total' => ':total', 'label' => ':label']),
            'review' => __('fields.stepper.review'),
            'blocked' => __('fields.stepper.blocked'),
            'empty' => __('fields.stepper.empty_value'),
            'submitting' => __('fields.stepper.submitting'),
            'states' => ['complete' => __('overlays.steps.complete'), 'current' => __('overlays.steps.current'), 'incomplete' => __('overlays.steps.incomplete')],
        ],
    ];
@endphp

{{-- A generic multi-step form (design-system.md §8.4): children marked data-form-step="key" are the steps, shown one at a time. "Next" runs the step's native constraints and a cancelable store-form-step-validate event, an optional review step lists the answers, the heading takes the focus on every change and the progress indicator shows where the person is. Distinct from the wizard step and the checkout stage. --}}
@if ($confirmed)
    <x-store.alert variant="success" {{ $attributes }}>{{ $confirmedText ?? __('fields.stepper.confirmed') }}</x-store.alert>
@else
    <form novalidate x-data="storeFormStepper(@js($config))" x-on:submit="submit" x-on:input="fieldInput" {{ $attributes->class('flex flex-col gap-6') }} data-form-stepper>
        <div x-ref="progress">
            <x-store.progress-indicator :label="$label" :steps="$statesFor(0)" :switchable="true" />
        </div>
        <h2 tabindex="-1" x-ref="heading" x-text="title" class="type-section-title break-words focus-visible:focus-ring">{{ $steps[0]['label'] }}</h2>
        <div role="alert" x-show="hasMessage" x-cloak class="flex min-w-0 flex-col gap-title-desc border border-danger p-action text-sm text-danger">
            <p x-text="message"></p>
            <ul class="list-inside list-disc">
                <template x-for="problem in problems" x-bind:key="problem.id">
                    <li><span x-text="problem.text"></span></li>
                </template>
            </ul>
        </div>
        {{ $slot }}
        @if ($review)
            <section x-ref="review" hidden class="flex flex-col gap-4" aria-label="{{ __('fields.stepper.review') }}">
                <p class="type-caption">{{ __('fields.stepper.review_hint') }}</p>
                <div class="flex flex-col gap-4">
                    <template x-for="group in groups" x-bind:key="group.key">
                        <div class="flex flex-col gap-2">
                            <h3 class="type-card-title break-words"><span x-text="group.label"></span></h3>
                            <dl class="grid gap-2 sm:grid-cols-[minmax(0,12rem)_minmax(0,1fr)]">
                                <template x-for="row in group.rows" x-bind:key="row.key">
                                    <div class="contents">
                                        <dt class="type-body min-w-0 break-words text-text-muted" x-text="row.term"></dt>
                                        <dd class="type-body min-w-0 break-words text-text-strong" x-text="row.text"></dd>
                                    </div>
                                </template>
                            </dl>
                        </div>
                    </template>
                </div>
            </section>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
            <x-store.button variant="secondary" x-on:click="previous" x-show="notFirst" x-cloak>{{ __('fields.stepper.back') }}</x-store.button>
            <span class="flex flex-1 justify-end gap-3">
                <x-store.button x-on:click="next" x-show="notLast" :x-cloak="$total === 1 ? true : null">{{ __('fields.stepper.next') }}</x-store.button>
                <x-store.button type="submit" x-show="last" :x-cloak="$total > 1 ? true : null" x-bind:aria-busy="submitting">{{ $submitLabel ?? __('fields.stepper.submit') }}</x-store.button>
            </span>
        </div>
        <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
    </form>
@endif
