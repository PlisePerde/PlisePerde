<div data-toast-region x-data="toastList" x-on:toast.window="push($event.detail)" class="pointer-events-none fixed inset-x-0 bottom-(--bottom-chrome) z-(--z-toast) flex flex-col items-center gap-2 p-card">
    <div role="status" aria-live="polite" class="contents">
        <template x-for="item in ofKind(false)" x-bind:key="item.id">
            <div class="pointer-events-auto flex w-full max-w-md flex-wrap items-center justify-end gap-x-action border border-(color:--toast-border) bg-(color:--toast-bg) py-1 ps-card pe-1 text-sm text-(color:--toast-fg) shadow-(--toast-shadow)">
                <p class="min-w-0 flex-1 basis-40 break-words py-2" x-text="item.message"></p>
                <button type="button" x-show="item.action" class="tap min-w-0 break-words px-2 font-medium underline" x-on:click="reload()" x-text="item.action"></button>
                <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" variant="inverse" x-on:click="close(item.id)" />
            </div>
        </template>
    </div>
    <div role="alert" aria-live="assertive" class="contents">
        <template x-for="item in ofKind(true)" x-bind:key="item.id">
            <div class="pointer-events-auto flex w-full max-w-md flex-wrap items-center justify-end gap-x-action border border-(color:--toast-danger-border) bg-(color:--toast-danger-bg) py-1 ps-card pe-1 text-sm text-(color:--toast-danger-fg) shadow-(--toast-shadow)">
                <p class="min-w-0 flex-1 basis-40 break-words py-2" x-text="item.message"></p>
                <button type="button" x-show="item.action" class="tap min-w-0 break-words px-2 font-medium underline" x-on:click="reload()" x-text="item.action"></button>
                <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" x-on:click="close(item.id)" />
            </div>
        </template>
    </div>
</div>
