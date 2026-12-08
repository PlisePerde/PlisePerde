@props(['columns', 'rows'])

{{-- The fabrics of a product side by side (U-07); a column nobody filled in is not drawn. --}}
<x-store.data-table :caption="__('wizard_details.fabric_table_title')" :columns="$columns" :rows="$rows" data-fabric-table />
