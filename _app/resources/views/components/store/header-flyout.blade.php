@props(['name', 'label', 'tapOpens' => false, 'pressOpens' => false, 'width' => 'wide'])

@php
    $config = config()->array('store.header_preview');
    $options = ['name' => $name, 'openDelay' => $config['open_delay_ms'], 'closeDelay' => $config['close_delay_ms'], 'tapOpens' => $tapOpens, 'pressOpens' => $pressOpens];
@endphp

{{-- A header icon with a panel under it (spec 065 B; the script reads the pointer, keys and focus on this wrapper, so the markup stays small): a resting mouse or the keyboard's focus opens it, Escape, a press outside and leaving close it. The trigger slot carries data-flyout-trigger, aria-controls="header-flyout-{name}" and the bound aria-expanded. The panel hangs under the whole group of icons, so it never leaves the screen. --}}
<div x-data="headerFlyout(@js($options))" {{ $attributes->class('flex') }} data-header-flyout="{{ $name }}">
    {{ $trigger }}
    <div id="header-flyout-{{ $name }}" x-ref="panel" role="group" aria-label="{{ $label }}" tabindex="-1" x-show="shown" x-cloak data-flyout-panel @class(['header-flyout', 'header-flyout-narrow' => $width === 'narrow'])>
        <div class="header-flyout-surface">{{ $slot }}</div>
    </div>
</div>
