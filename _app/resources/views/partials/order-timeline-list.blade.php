<ol @class(['flex min-w-0 flex-col', $class]) aria-label="{{ __('commerce.timeline.label') }}">
    @foreach ($steps as $step)
        @php $state = $states[$step['state']]; @endphp
        <li class="flex min-w-0 gap-3 pb-stack last:pb-0" data-step-state="{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
            @include('partials.order-timeline-mark', ['state' => $state, 'number' => $loop->iteration])
            <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                <p class="{{ $state['text'] }} break-words">{{ $step['label'] }}<span class="sr-only">: {{ __('commerce.timeline.state_'.$step['state']) }}</span></p>
                @if (($step['at'] ?? null) !== null)
                    <p class="type-caption"><time datetime="{{ \Carbon\CarbonImmutable::parse($step['at'])->toIso8601String() }}">{{ $clock->longDateTime($step['at']) }}</time></p>
                @endif
                @if (($step['note'] ?? null) !== null)
                    <p class="type-body break-words">{{ $step['note'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
