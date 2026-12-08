@props(['rows', 'tabular' => []])

{{-- The specification of a product: a label and a value per row, stacked on a phone. tabular names the rows whose value is a bare measure or code and is set with figures of one width (DS-09); a sentence never is. --}}
<table role="table" {{ $attributes->class('type-body w-full table-fixed border-collapse border-t border-border text-start max-sm:block') }}>
    <tbody role="rowgroup" class="max-sm:block">
        @foreach ($rows as $label => $value)
            <tr role="row" class="border-b border-border max-sm:block">
                <th role="rowheader" scope="row" class="w-2/5 break-words border-border px-card py-card-compact text-start align-top font-medium max-sm:block max-sm:w-full max-sm:pb-0 sm:border-e">{{ $label }}</th>
                <td role="cell" @class(['break-words px-card py-card-compact align-top text-text-strong max-sm:block max-sm:pt-title-desc-tight', 'tabular-nums' => in_array($label, $tabular, true)])>{{ $value }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
