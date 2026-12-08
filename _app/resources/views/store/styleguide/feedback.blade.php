@php
@endphp

<div class="flex flex-col gap-6" data-styleguide-feedback>
    <h3 class="heading-card">Feedback</h3>
    <div class="specimens max-w-xl">
        <x-store.alert>Information message</x-store.alert>
        <x-store.alert variant="success">Saved</x-store.alert>
        <x-store.alert variant="warning">Stock is running low</x-store.alert>
        <x-store.alert variant="danger">Something went wrong</x-store.alert>
        <x-store.empty-state title="Nothing here yet" description="One sentence and one action." />
    </div>
</div>
