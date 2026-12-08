@php
    $health = app(\App\Services\Messaging\Health\MailHealth::class)->report();
    $rates = $health['rates'];
    $stateColor = static fn (string $state): string => match ($state) { 'pass' => 'success', 'missing' => 'danger', default => 'warning' };
    $manualOk = static fn (?string $manual): bool => $manual === 'ok';
@endphp
<div class="space-y-6 text-sm">
    <section class="space-y-2">
        <h3 class="font-medium">{{ __('notification_templates.health.dns_title') }}</h3>
        @if ($health['domain'] === null)
            <p>{{ __('notification_templates.health.no_domain') }}</p>
        @else
            <p>{{ __('notification_templates.health.domain') }}: <span class="tabular-nums">{{ $health['domain'] }}</span></p>
            <dl class="space-y-2">
                @foreach ($health['dns'] as $name => $check)
                    <div class="flex flex-wrap items-center gap-2">
                        <dt class="w-24 text-xs font-medium">{{ __('notification_templates.health.'.$name) }}</dt>
                        <dd class="flex flex-wrap items-center gap-2">
                            <x-filament::badge :color="$stateColor($check['state'])">{{ __('notification_templates.health.'.$check['state']) }}</x-filament::badge>
                            @if ($check['state'] === 'unknown' && $manualOk($check['manual']))
                                <x-filament::badge color="info">{{ __('notification_templates.health.manual_ok') }}</x-filament::badge>
                            @endif
                            @if ($name === 'dmarc' && $check['detail'])
                                <span class="text-xs">{{ __('notification_templates.health.detail_dmarc_policy', ['policy' => $check['detail']]) }}</span>
                            @elseif ($name === 'dkim' && $check['detail'])
                                <span class="text-xs">{{ __('notification_templates.health.detail_dkim_selector', ['selector' => $check['detail']]) }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
            @if ($health['offline'])
                <p class="text-xs">{{ __('notification_templates.health.dns_offline') }}</p>
            @endif
        @endif
        <p class="text-xs">{{ __('notification_templates.health.dns_hint') }}</p>
    </section>

    <section class="space-y-2">
        <h3 class="font-medium">{{ __('notification_templates.health.rates_title') }} · {{ __('notification_templates.health.window', ['days' => $rates['days']]) }}</h3>
        @if ($rates['sent'] === 0)
            <p>{{ __('notification_templates.health.no_traffic') }}</p>
        @else
            <p>{{ __('notification_templates.health.sent') }}: {{ $rates['sent'] }}</p>
            <p>
                {{ __('notification_templates.health.bounce_rate') }}: {{ __('notification_templates.health.permille', ['value' => $rates['bounce_permille'], 'threshold' => $rates['bounce_threshold']]) }}
                <x-filament::badge :color="$rates['bounce_over'] ? 'danger' : 'success'">{{ __($rates['bounce_over'] ? 'notification_templates.health.over' : 'notification_templates.health.ok') }}</x-filament::badge>
            </p>
            <p>
                {{ __('notification_templates.health.complaint_rate') }}: {{ __('notification_templates.health.permille', ['value' => $rates['complaint_permille'], 'threshold' => $rates['complaint_threshold']]) }}
                <x-filament::badge :color="$rates['complaint_over'] ? 'danger' : 'success'">{{ __($rates['complaint_over'] ? 'notification_templates.health.over' : 'notification_templates.health.ok') }}</x-filament::badge>
            </p>
        @endif
    </section>

    <section class="space-y-2">
        <h3 class="font-medium">{{ __('notification_templates.health.unsubscribe_title') }}</h3>
        @foreach ($health['unsubscribe'] as $key => $present)
            <p>
                {{ trans()->has('mail_templates.'.$key) ? __('mail_templates.'.$key) : $key }}
                <x-filament::badge :color="$present ? 'success' : 'danger'">{{ __($present ? 'notification_templates.health.unsubscribe_ok' : 'notification_templates.health.unsubscribe_missing') }}</x-filament::badge>
            </p>
        @endforeach
    </section>

    <section class="space-y-2">
        <h3 class="font-medium">{{ __('notification_templates.health.suppressed') }}</h3>
        <p>{{ __('notification_templates.health.suppressed_count', ['count' => $health['suppressed']]) }}
            @if (\App\Filament\Resources\SuppressedAddresses\SuppressedAddressResource::canViewAny())
                · <a class="underline" href="{{ \App\Filament\Resources\SuppressedAddresses\SuppressedAddressResource::getUrl('index') }}">{{ __('notification_templates.health.suppressed_link') }}</a>
            @endif
        </p>
    </section>
</div>
