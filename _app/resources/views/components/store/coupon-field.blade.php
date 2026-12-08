@props(['state' => 'idle', 'code' => null, 'error' => null, 'name' => 'coupon', 'message' => null, 'model' => null, 'submit' => null, 'apply' => null, 'remove' => null, 'collapsed' => false])

@php
    $applied = $state === 'applied' && $code !== null;
    $busy = $state === 'applying';
    $error = $state === 'invalid' ? ($error ?? __('store.coupon.invalid')) : null;
    // A folded box opens by itself when it has something to show.
    $folds = $collapsed && ! $applied;
    $unfolded = $busy || $error !== null;
    // A page with its own form applies the code with a click and the Enter key; otherwise the box is the form.
    $form = ! $applied && $submit !== null;
    $tag = $form ? 'form' : 'div';
    $inputAttributes = new \Illuminate\View\ComponentAttributeBag(array_filter(['wire:model' => $model, 'wire:keydown.enter.prevent' => $apply]));
    $applyAttributes = new \Illuminate\View\ComponentAttributeBag(array_filter(['wire:click' => $apply, 'wire:loading.attr' => $form ? 'aria-busy' : null, 'wire:target' => $form ? $submit : null]));
    $removeAttributes = new \Illuminate\View\ComponentAttributeBag($remove === null ? [] : ['wire:click' => $remove, 'wire:loading.attr' => 'aria-busy', 'wire:target' => $remove]);
@endphp

{{-- The coupon box in its four states (idle, applying, applied, invalid); the cart and the payment page hand it their Livewire property and actions. collapsed keeps it behind one line until the visitor asks for it. --}}
<div {{ $attributes->class('flex min-w-0 max-w-xl flex-col gap-action') }} data-coupon-field="{{ $state }}">
    @if ($applied)
        <div class="type-body flex flex-wrap items-center justify-between gap-x-4 border border-border-subtle p-card" role="status">
            <p class="flex min-w-0 items-center gap-2">
                <x-store.icon name="check-circle" size="size-4 shrink-0 text-success" />
                <span class="min-w-0 break-words wrap-anywhere">
                    @if ($message === null)
                        {{ __('commerce.coupon.applied', ['code' => $code]) }}
                    @else
                        {{ $message }} <span class="type-data">{{ $code }}</span>
                    @endif
                </span>
            </p>
            <button type="button" class="tap inline-flex items-center underline" {{ $removeAttributes }} data-coupon-remove>{{ __('commerce.coupon.remove') }}</button>
        </div>
    @else
        @if ($folds)
            <details @if ($unfolded) open @endif wire:ignore.self data-coupon-fold>
                <summary class="tap type-label flex cursor-pointer items-center underline">{{ __('ds2_checkout.coupon_toggle') }}</summary>
        @endif
        <{{ $tag }} class="flex min-w-0 flex-col gap-action" @if ($form) wire:submit="{{ $submit }}" @endif @if ($busy) aria-busy="true" @endif>
            <x-store.field :name="$name" :label="__('store.coupon.label')" :error="$error" class="min-w-0">
                <div class="flex flex-wrap items-stretch gap-action">
                    <div class="flex min-w-0 flex-1 basis-40 flex-col">
                        <x-store.input :name="$name" maxlength="64" autocomplete="off" autocapitalize="characters" enterkeyhint="go" :error="$error" :value="$model === null ? $code : null" :readonly="$busy" :attributes="$inputAttributes" />
                    </div>
                    <x-store.button :type="$apply === null ? 'submit' : 'button'" variant="secondary" class="max-sm:grow" :aria-disabled="$busy ? 'true' : null" :attributes="$applyAttributes">
                        @if ($busy)
                            <x-store.spinner size="size-4" />
                        @endif
                        {{ __('checkout_flow.coupon_apply') }}
                    </x-store.button>
                </div>
            </x-store.field>
        </{{ $tag }}>
        @if ($busy)
            <p class="type-body" role="status">{{ __('commerce.coupon.applying') }}</p>
        @endif
        @if ($folds)
            </details>
        @endif
    @endif
</div>
