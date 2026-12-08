<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-load
        x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('signature-pad') }}"
        x-data="signaturePad({
            state: $wire.$entangle(@js($getStatePath())),
            penWidth: @js($getPenWidth()),
            penColor: @js($getPenColor()),
        })"
        class="flex flex-col gap-2"
        wire:ignore
    >
        <canvas x-ref="canvas" width="{{ $getCanvasWidth() }}" height="{{ $getCanvasHeight() }}" class="w-full touch-none border border-gray-300 bg-white" role="img" aria-label="{{ $getLabel() }}" x-on:pointerdown.prevent="start($event)" x-on:pointermove.prevent="move($event)" x-on:pointerup="end()" x-on:pointercancel="end()"></canvas>
        <x-filament::button type="button" color="gray" size="sm" class="self-start" x-on:click="clear()">{{ __('admin.task.clear_signature') }}</x-filament::button>
    </div>
</x-dynamic-component>
