@php
    $sampleColumns = ['name' => 'Name', 'width' => 'Width', 'price' => 'Price'];
    $sampleRows = [['name' => 'Small', 'width' => '100', 'price' => '1.335'], ['name' => 'Large', 'width' => '240', 'price' => '2.450']];
    $sampleNumeric = ['width', 'price'];
@endphp

<div class="flex flex-col gap-6" data-styleguide-data>
    <h3 class="heading-card">Data and lists</h3>
    <div class="specimens">
    <ul class="max-w-xl border-t border-gray-200">
        <x-store.list-row title="Order 1042" description="Shipped today" meta="1.335 TL" href="#main" icon="shopping-bag" />
        <x-store.list-row title="Delivery address" description="Istanbul" icon="map-pin" />
    </ul>
    <x-store.data-table caption="Sizes" :columns="$sampleColumns" :rows="$sampleRows" :numeric="$sampleNumeric" />
    <x-store.data-table caption="Sizes with a row header that stays" :columns="$sampleColumns" :rows="$sampleRows" :numeric="$sampleNumeric" :sticky="true" class="max-w-xs" />
    </div>
</div>
