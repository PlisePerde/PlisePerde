@props(['rows', 'tabular' => [], 'split' => false])

{{-- The specification of a product: a label and a value per row, stacked on a phone. tabular names the rows whose value is a bare measure or code and is set with figures of one width (DS-09); a sentence never is. split: on a wide screen the rows run in two columns of hairlines, label muted and value strong, without the outer box (DS-45p). --}}
@if ($split)
<table role="table" {{ $attributes->class('type-body block w-full text-start') }} data-spec-split>
    <tbody role="rowgroup" class="grid border-t border-border lg:grid-cols-2 lg:gap-x-section">
        @foreach ($rows as $label => $value)
            <tr role="row" class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-x-stack border-b border-border py-card-compact max-sm:grid-cols-1 max-sm:gap-y-title-desc-tight">
                <th role="rowheader" scope="row" class="min-w-0 break-words text-start align-top font-normal text-text-muted">{{ $label }}</th>
                <td role="cell" @class(['min-w-0 break-words align-top font-medium text-text-strong', 'tabular-nums' => in_array($label, $tabular, true)])>{{ $value }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@else
<table role="table" {{ $attributes->class('type-body w-full table-fixed border-collapse border border-border text-start max-sm:block') }}>
    <tbody role="rowgroup" class="max-sm:block">
        @foreach ($rows as $label => $value)
            <tr role="row" class="border-b border-border max-sm:block">
                <th role="rowheader" scope="row" class="w-2/5 break-words border-border px-card py-card-compact text-start align-top font-medium max-sm:block max-sm:w-full max-sm:pb-0 sm:border-e">{{ $label }}</th>
                <td role="cell" @class(['break-words px-card py-card-compact align-top text-text-strong max-sm:block max-sm:pt-title-desc-tight', 'tabular-nums' => in_array($label, $tabular, true)])>{{ $value }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif
