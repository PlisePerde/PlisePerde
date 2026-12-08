@props(['block'])

@php
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    // A full address, a site path or an inline data: picture is used as it is; anything else is a file on the public disk.
    $address = static fn (string $path): string => preg_match('#^(?:https?:|data:|/)#', $path) === 1 ? $path : $disk->url($path);
    $captions = $block['captions'] ?? [];
    $hasTranscript = isset($block['transcript']) && $block['transcript'] !== '';
@endphp

<figure {{ $attributes->class('flex min-w-0 flex-col gap-action') }} data-video-block>
    @isset($block['title'])
        <h2 class="type-section-title break-words">{{ $block['title'] }}</h2>
    @endisset
    @if (isset($block['file']))
        <video controls preload="metadata" playsinline @isset($block['poster']) poster="{{ $address($block['poster']) }}" @endisset class="w-full border border-border bg-scrim" src="{{ $disk->url($block['file']) }}">
            @foreach ($captions as $caption)
                <track kind="captions" src="{{ $address($caption['file']) }}" srclang="{{ $caption['language'] }}" label="{{ $caption['label'] }}" @if ($loop->first) default @endif>
            @endforeach
        </video>
    @else
        {{-- A video kept elsewhere is only linked: nothing of that site loads before the visitor asks for it. --}}
        <p><x-store.button variant="secondary" :href="$block['url']" target="_blank" rel="noopener"><x-store.icon name="play" size="sm" />{{ __('store.watch_video') }}</x-store.button></p>
    @endif
    @isset($block['description'])
        <figcaption class="type-body break-words">{{ $block['description'] }}</figcaption>
    @endisset
    @if ($hasTranscript)
        <details class="group/transcript border border-border" data-video-transcript>
            <summary class="tap type-label disclosure-summary flex cursor-pointer items-center justify-between gap-action px-card py-title-desc text-text-strong focus-visible:focus-ring-inset"><span class="min-w-0 break-words">{{ __('media.transcript') }}</span><x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/transcript:rotate-180" /></summary>
            <div class="type-body break-words border-t border-border p-card">
                @foreach (preg_split('/\R{2,}/', trim($block['transcript'])) ?: [] as $paragraph)
                    <p class="mb-2 last:mb-0">{{ $paragraph }}</p>
                @endforeach
            </div>
        </details>
    @endif
</figure>
