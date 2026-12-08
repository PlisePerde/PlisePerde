<div class="flex flex-col gap-4">
    <p class="font-medium">{{ $overview['status'] }}</p>
    @if ($overview['note'])
        <p><span class="font-medium">{{ __('returns.page.staff_note') }}:</span> {{ $overview['note'] }}</p>
    @endif
    @if ($overview['code'])
        <p><span class="font-medium">{{ __('returns.page.shipping_code') }}:</span> <span class="tabular-nums">{{ $overview['code'] }}</span></p>
    @endif
    @if ($overview['refunded'])
        <p>{{ $overview['refunded'] }}</p>
    @endif
    @if ($overview['proof'])
        <p>{{ $overview['proof'] }}</p>
    @endif
    @if ($overview['account'])
        <p>{{ $overview['account'] }}</p>
    @endif
    <div>
        <p class="font-medium">{{ __('returns.page.timeline') }}</p>
        <ol class="mt-2 flex flex-col gap-1">
            @foreach ($overview['timeline'] as $step)
                <li><span class="tabular-nums text-sm">{{ $step['at'] }}</span> · {{ $step['status'] }}</li>
            @endforeach
        </ol>
    </div>
</div>
