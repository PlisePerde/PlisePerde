@props(['restoreUrl' => null, 'restoreAction' => null, 'signInUrl' => null])

@php
    $actions = array_values(array_filter([
        $restoreUrl !== null || $restoreAction !== null ? ['label' => __('shopping.payment.actions.restore_cart'), 'href' => $restoreUrl, 'wire' => $restoreAction, 'variant' => 'primary'] : null,
        $signInUrl !== null ? ['label' => __('shopping.payment.actions.sign_in'), 'href' => $signInUrl, 'variant' => 'secondary'] : null,
    ]));
@endphp

{{-- The checkout session ended (idle or signed out elsewhere): says so in one alert and offers to bring the saved cart back or to sign in again. It is the payment state panel in its session_expired state, so both look and read the same. --}}
<x-store.payment-state-panel state="session_expired" :actions="$actions" {{ $attributes }} data-session-expired />
