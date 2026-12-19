@php
    // The varieties page above its guide (spec 106 design.md, ADR-0843): pleated blinds split along four axes, drawn as a tree from one
    // root. Every variety is a link to the page that owns it and every axis ends at its hub; nothing here is typed by hand (VarietyAtlas).
@endphp

<section class="container-page section-space-bottom" aria-labelledby="variety-atlas-heading" data-variety-atlas>
    <div class="flex min-w-0 flex-col gap-group">
        <x-store.title-block :title="__('store.varieties_page.title')" :description="__('store.varieties_page.intro')" :level="2" id="variety-atlas-heading" />
        <div class="variety-atlas">
            <div class="variety-root">
                <span class="variety-root-mark" aria-hidden="true"></span>
                <span class="type-card-title">{{ __('store.varieties_page.root') }}</span>
                <span class="type-caption text-text-muted">{{ trans_choice('store.varieties_page.axes_count', count($atlas['axes']), ['count' => count($atlas['axes'])]) }}</span>
            </div>
            <ol class="variety-axes" aria-label="{{ __('store.varieties_page.axes_label') }}">
                @foreach ($atlas['axes'] as $axis)
                    <li class="variety-axis" data-variety-axis="{{ $axis['key'] }}">
                        <div class="variety-axis-head">
                            <span class="variety-letter" aria-hidden="true">{{ $axis['letter'] }}</span>
                            <div class="flex min-w-0 flex-col gap-1">
                                <h3 class="type-card-title min-w-0 break-words">{{ $axis['name'] }}</h3>
                                <p class="type-caption text-text-muted">{{ $axis['question'] }}</p>
                            </div>
                            <p class="variety-count"><span class="type-price-lg tabular-nums">{{ $axis['count'] }}</span><span class="type-caption text-text-muted">{{ trans_choice('store.varieties_page.variety_word', $axis['count']) }}</span></p>
                        </div>
                        @if ($axis['leaves'] !== [])
                            <ul class="variety-leaves">
                                @foreach ($axis['leaves'] as $leaf)
                                    <li><a href="{{ $leaf['url'] }}" class="variety-leaf" data-variety-leaf>{{ $leaf['name'] }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($axis['groups'] !== [])
                            <ul class="variety-groups">
                                @foreach ($axis['groups'] as $group)
                                    <li>
                                        <details class="variety-group" data-variety-group="{{ $group['key'] }}">
                                            <summary class="variety-group-summary">
                                                <span class="min-w-0 flex-1">{{ $group['name'] }}</span>
                                                <span class="type-caption text-text-muted tabular-nums">{{ trans_choice('store.varieties_page.group_count', count($group['leaves']), ['count' => count($group['leaves'])]) }}</span>
                                                <x-store.icon name="chevron-down" size="sm" class="variety-group-chevron" />
                                            </summary>
                                            <ul class="variety-leaves">
                                                @foreach ($group['leaves'] as $leaf)
                                                    <li><a href="{{ $leaf['url'] }}" class="variety-leaf" data-variety-leaf>{{ $leaf['name'] }}</a></li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($axis['owner'] !== null)
                            <a href="{{ $axis['owner']['url'] }}" class="variety-owner" data-variety-owner>
                                <span class="min-w-0">{{ $axis['owner']['name'] }}</span>
                                <x-store.icon name="arrow-right" size="sm" />
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
