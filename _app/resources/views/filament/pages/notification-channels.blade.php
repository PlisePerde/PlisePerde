@php
    $data = \App\Filament\Pages\NotificationTemplates::channelTexts(is_string($language ?? null) ? $language : '');
@endphp
<div class="space-y-4 text-sm">
    <h3 class="font-medium">{{ __('notification_followups.sms_texts') }}</h3>
    <dl class="space-y-2">
        @foreach ($data['sms'] as $row)
            <div>
                <dt class="text-xs font-medium">{{ $row['name'] }} · {{ __('order_ops.preview.characters', ['count' => $row['length']]) }}</dt>
                <dd>{{ $row['text'] }}</dd>
            </div>
        @endforeach
    </dl>
    <h3 class="font-medium">{{ __('notification_followups.whatsapp_approvals') }}</h3>
    @forelse ($data['whatsapp'] as $row)
        <p>
            <span class="text-xs">{{ $row['template'] }} · {{ $row['locale'] }}</span>
            <x-filament::badge :color="$row['status'] === 'approved' ? 'success' : ($row['status'] === 'rejected' ? 'danger' : 'warning')">{{ __('notification_followups.approval.'.$row['status']) }}</x-filament::badge>
        </p>
    @empty
        <p>{{ __('notification_followups.no_approvals') }}</p>
    @endforelse
</div>
