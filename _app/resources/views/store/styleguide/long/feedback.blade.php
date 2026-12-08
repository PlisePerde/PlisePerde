@php
    $sgFeedbackSteps = [['label' => $long['word'], 'state' => 'complete'], ['label' => $long['code'], 'description' => $long['text'], 'state' => 'current']];
    $sgFeedbackSteps2 = [['label' => $long['word'], 'state' => 'invalid'], ['label' => $long['title'], 'state' => 'incomplete']];
@endphp

<div class="sg-long" data-specimen="long" data-specimen-of="alert" id="sg-l-alert" lang="{{ $german }}">
    <x-store.alert variant="danger">{{ $long['error'] }} {{ $long['code'] }}</x-store.alert>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="empty-state" id="sg-l-empty-state" lang="{{ $german }}">
    <x-store.empty-state :level="3" :title="$long['word']" :description="$long['text'].' '.$long['code']"><x-store.button>{{ $long['title'] }}</x-store.button></x-store.empty-state>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="state-panel" id="sg-l-state-panel" lang="{{ $german }}">
    <x-store.state-panel variant="error" :level="3" :title="$long['word']" :message="$long['text'].' '.$long['code']" :retry="true" :retry-label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="retry-block" id="sg-l-retry-block" lang="{{ $german }}">
    <x-store.retry-block :message="$long['text'].' '.$long['code']" retry-action="load" :retry-label="$long['title']" report-url="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="async-region" id="sg-l-async-region" lang="{{ $german }}">
    <x-store.async-region state="loading" :label="$long['title']" />
    <x-store.async-region state="ready"><p class="type-body">{{ $long['code'] }}</p></x-store.async-region>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="progress-bar" id="sg-l-progress-bar" lang="{{ $german }}">
    <x-store.progress-bar id="sg-l-bar" :label="$long['title']" :value="60" state="error" :helper="$long['error']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="progress-indicator" id="sg-l-progress-indicator" lang="{{ $german }}">
    <x-store.progress-indicator :label="$long['title']" orientation="vertical" :steps="$sgFeedbackSteps" />
    <x-store.progress-indicator :label="$long['label']" :steps="$sgFeedbackSteps2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="inline-loading" id="sg-l-inline-loading" lang="{{ $german }}">
    <x-store.inline-loading :text="$long['text'].' '.$long['code']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tooltip" id="sg-l-tooltip" lang="{{ $german }}">
    <x-store.tooltip id="sg-l-tip" :text="$long['text']" placement="bottom"><x-store.button variant="secondary">{{ $long['word'] }}</x-store.button></x-store.tooltip>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="toggletip" id="sg-l-toggletip" lang="{{ $german }}">
    <x-store.toggletip id="sg-l-toggle-tip" :text="$long['text']" :label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="popover" id="sg-l-popover" lang="{{ $german }}">
    <x-store.popover id="sg-l-pop" :label="$long['title']" :title="$long['word']"><p>{{ $long['text'] }} {{ $long['code'] }}</p><x-slot:actions><x-store.button size="sm">{{ $long['label'] }}</x-store.button></x-slot:actions></x-store.popover>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="dialog" id="sg-l-dialog" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-l-dialog-box')">{{ $long['title'] }}</x-store.button>
    <x-store.dialog name="sg-l-dialog-box" :title="$long['word'].' '.$long['code']" size="sm"><p class="type-body">{{ $long['text'] }}</p></x-store.dialog>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="modal" id="sg-l-modal" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-l-modal-box')">{{ $long['title'] }}</x-store.button>
    <x-store.modal name="sg-l-modal-box" :title="$long['word']"><p class="type-body">{{ $long['text'] }} {{ $long['code'] }}</p></x-store.modal>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="bottom-sheet" id="sg-l-bottom-sheet" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-l-sheet-box')">{{ $long['title'] }}</x-store.button>
    <x-store.bottom-sheet name="sg-l-sheet-box" :title="$long['word']"><p class="type-body">{{ $long['text'] }} {{ $long['code'] }}</p></x-store.bottom-sheet>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="drawer" id="sg-l-drawer" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-l-drawer-box')">{{ $long['title'] }}</x-store.button>
    <x-store.drawer name="sg-l-drawer-box" :title="$long['word']"><p class="type-body">{{ $long['text'] }} {{ $long['code'] }}</p></x-store.drawer>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="toast" id="sg-l-toast" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('toast', { message: '{{ $long['title'] }} {{ $long['code'] }}' })">{{ $long['label'] }}</x-store.button>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="install-prompt" id="sg-l-install-prompt">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-install-prompt')">{{ $long['label'] }}</x-store.button>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="update-prompt" id="sg-l-update-prompt">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-update-prompt')">{{ $long['label'] }}</x-store.button>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="turnstile" id="sg-l-turnstile">
    <x-store.turnstile />
</div>
