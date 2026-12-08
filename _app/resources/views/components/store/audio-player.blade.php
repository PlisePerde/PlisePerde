@props(['src', 'title', 'transcript' => null, 'disabled' => false])

@php
    $config = [
        'rates' => config('media.audio_rates'),
        'disabled' => (bool) $disabled,
        'labels' => [
            'play' => __('media.play'),
            'pause' => __('media.pause'),
            'mute' => __('media.mute'),
            'unmute' => __('media.unmute'),
            'rate' => __('media.playback_rate', ['rate' => ':rate']),
            'time' => __('media.image_counter', ['current' => ':current', 'total' => ':total']),
            'loading' => __('media.audio_loading'),
        ],
    ];
    $firstRateLabel = __('media.playback_rate', ['rate' => '1×']);
@endphp

{{-- A native audio element with accessible custom controls (design-system.md §8). Without a script the browser's own controls stay. The transcript is a native disclosure, so it works without a script too. --}}
<div role="group" aria-label="{{ __('media.audio_label', ['title' => $title]) }}" x-data="storeAudioPlayer(@js($config))" x-bind:aria-busy="busy" {{ $attributes->class('flex min-w-0 flex-col gap-action border border-border p-card') }} @if ($disabled) aria-disabled="true" @endif data-audio-player>
    <audio x-ref="audio" preload="metadata" @unless ($disabled) src="{{ $src }}" controls @endunless class="w-full" x-on:loadedmetadata="meta" x-on:durationchange="meta" x-on:timeupdate="sync" x-on:play="started" x-on:playing="started" x-on:pause="stopped" x-on:ended="stopped" x-on:waiting="waiting" x-on:canplay="meta" x-on:error="broken" x-on:volumechange="volumeChanged">
        <p>{{ __('media.audio_fallback') }} <x-store.link :href="$src" download :file-type="''" class="underline underline-offset-2">{{ __('media.download') }}</x-store.link></p>
    </audio>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1" data-audio-controls>
        <x-store.icon-button variant="outline" :label="__('media.play')" x-bind:aria-label="playLabel" x-bind:disabled="inactive" x-on:click="toggle" :disabled="$disabled">
            <x-store.icon name="play" x-show="! playing" />
            <x-store.icon name="pause" x-show="playing" x-cloak />
        </x-store.icon-button>
        <p class="type-data shrink-0 tabular-nums"><span x-text="currentText">0:00</span> / <span x-text="durationText">0:00</span></p>
        <input type="range" min="0" max="0" step="1" value="0" aria-label="{{ __('media.seek') }}" x-bind:max="duration" x-bind:value="current" x-bind:aria-valuetext="seekText" x-bind:disabled="inactive" x-on:input="seek" @disabled($disabled) class="store-range min-w-0 flex-1 basis-32">
        <x-store.icon-button variant="outline" :label="__('media.mute')" x-bind:aria-label="muteLabel" x-bind:disabled="inactive" x-on:click="toggleMute" :disabled="$disabled">
            <x-store.icon name="speaker-wave" x-show="! muted" />
            <x-store.icon name="speaker-x-mark" x-show="muted" x-cloak />
        </x-store.icon-button>
        <input type="range" min="0" max="1" step="{{ config('media.audio_volume_step') }}" value="1" aria-label="{{ __('media.volume') }}" x-bind:value="volume" x-bind:disabled="inactive" x-on:input="setVolume" @disabled($disabled) class="store-range w-24">
        <x-store.button variant="secondary" class="type-data min-w-11" :aria-label="$firstRateLabel" x-bind:aria-label="rateLabel" x-bind:disabled="inactive" x-on:click="cycleRate" :disabled="$disabled"><span x-text="rateText">1×</span></x-store.button>
    </div>
    <p role="status" class="sr-only" x-text="statusText"></p>
    <x-store.helper-text tone="danger" x-show="failed" x-cloak>{{ __('media.audio_error') }}</x-store.helper-text>
    @if ($transcript !== null && $transcript !== '')
        <details class="group/transcript border border-border" data-audio-transcript>
            <summary class="tap type-label disclosure-summary flex cursor-pointer items-center justify-between gap-action px-card py-title-desc text-text-strong focus-visible:focus-ring-inset"><span class="min-w-0 break-words">{{ __('media.transcript') }}</span><x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/transcript:rotate-180" /></summary>
            <div class="type-body break-words border-t border-border p-card">
                @foreach (preg_split('/\R{2,}/', trim($transcript)) ?: [] as $paragraph)
                    <p class="mb-2 last:mb-0">{{ $paragraph }}</p>
                @endforeach
            </div>
        </details>
    @endif
</div>
