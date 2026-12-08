@php
    $general = app(\App\Settings\GeneralSettings::class);
    $name = trim($general->developer_name);
    $url = trim($general->developer_url);
@endphp
@if ($name !== '')
    <p class="py-4 text-center text-xs text-gray-600 dark:text-gray-400">
        @if (preg_match('#^https?://#i', $url) === 1)
            <a href="{{ $url }}" target="_blank" rel="noopener">{{ $name }}</a>
        @else
            {{ $name }}
        @endif
    </p>
@endif
