@props(['state' => 'processing', 'message' => null, 'reason' => null, 'reasonLang' => null, 'actions' => []])

@php
    $states = [
        'processing' => ['icon' => null, 'tone' => 'border-border-strong text-text-strong', 'role' => 'status', 'busy' => true],
        'verifying' => ['icon' => null, 'tone' => 'border-border-strong text-text-strong', 'role' => 'status', 'busy' => true],
        'redirecting' => ['icon' => null, 'tone' => 'border-border-strong text-text-strong', 'role' => 'status', 'busy' => true],
        'pending' => ['icon' => 'clock', 'tone' => 'border-warning text-warning', 'role' => 'status', 'busy' => false],
        'declined' => ['icon' => 'exclamation-circle', 'tone' => 'border-danger text-danger', 'role' => 'alert', 'busy' => false],
        'failed' => ['icon' => 'x-circle', 'tone' => 'border-danger text-danger', 'role' => 'alert', 'busy' => false],
        'timed_out' => ['icon' => 'clock', 'tone' => 'border-warning text-warning', 'role' => 'alert', 'busy' => false],
        'unavailable' => ['icon' => 'exclamation-triangle', 'tone' => 'border-warning text-warning', 'role' => 'alert', 'busy' => false],
        'session_expired' => ['icon' => 'lock-closed', 'tone' => 'border-warning text-warning', 'role' => 'alert', 'busy' => false],
    ];
    // A state this panel does not know must not claim that a payment is running.
    $state = array_key_exists($state, $states) ? $state : 'unavailable';
    $chosen = $states[$state];
    $texts = in_array($state, ['pending', 'failed', 'unavailable'], true) ? 'ds2_checkout.payment_state.' : 'shopping.payment.';
    $actions = array_values($actions);
    $actionBags = array_map(static fn (array $action): \Illuminate\View\ComponentAttributeBag => new \Illuminate\View\ComponentAttributeBag(array_filter(['wire:click' => $action['wire'] ?? null], static fn (?string $value): bool => $value !== null)), $actions);
@endphp

{{-- What the payment is doing and what the customer can do about it. In progress (processing, verifying, redirecting) it is a polite status with a spinner; a payment still awaited (pending) is a status with what to do; a refusal, a failure, an unreachable payment page, a timeout or an expired session is an alert with the actions to go on: each action is a link (href) or a Livewire call (wire), with a variant. The reason from the bank is shown as text, never alone in colour; reasonLang names its language. The slot adds what belongs to the state. --}}
<section {{ $attributes->class(['flex min-w-0 flex-col gap-action border bg-surface p-card', $chosen['tone']]) }} aria-label="{{ __('shopping.payment.label') }}" data-payment-state="{{ $state }}">
    <div role="{{ $chosen['role'] }}" @if ($chosen['busy']) aria-busy="true" @endif class="flex min-w-0 items-start gap-3">
        @if ($chosen['busy'])
            <x-store.spinner size="mt-0.5 size-5" />
        @else
            <x-store.icon :name="$chosen['icon']" size="mt-0.5 size-5" />
        @endif
        <div class="flex min-w-0 flex-col gap-title-desc-tight">
            <p class="type-card-title break-words">{{ __($texts.$state.'.title') }}</p>
            <p class="type-body break-words">{{ $message ?? __($texts.$state.'.message') }}</p>
            @if ($reason !== null)
                <p class="type-body break-words text-text-strong" data-payment-reason @if ($reasonLang !== null) lang="{{ $reasonLang }}" @endif>{{ __('shopping.payment.reason', ['reason' => $reason]) }}</p>
            @endif
        </div>
    </div>
    @if (! $slot->isEmpty())
        <div class="flex min-w-0 flex-col gap-action text-text-strong">{{ $slot }}</div>
    @endif
    @if ($actions !== [])
        <div class="flex flex-wrap gap-action" data-payment-actions>
            @foreach ($actions as $index => $action)
                @if (($action['href'] ?? null) !== null)
                    <x-store.button :href="$action['href']" :variant="$action['variant'] ?? 'secondary'" class="max-sm:w-full">{{ $action['label'] }}</x-store.button>
                @else
                    <x-store.button :variant="$action['variant'] ?? 'secondary'" class="max-sm:w-full" :attributes="$actionBags[$index]">{{ $action['label'] }}</x-store.button>
                @endif
            @endforeach
        </div>
    @endif
</section>
