@props(['caption', 'columns', 'rows', 'numeric' => [], 'tabular' => [], 'empty' => '—', 'emptyMessage' => null, 'sticky' => false, 'hideCaption' => false, 'selectable' => false, 'name' => null, 'selected' => null])

@php
    // Every cell value goes through e() here, so the HtmlString holds only escaped text and the markup a caller hands over as Htmlable. Cells are written as one string per row: inside a Livewire view every @foreach or @if adds morph markers, and a long table would swell the page.
    $cell = fn (string $tag, mixed $content, ?string $class = null, ?string $scope = null): string => '<'.$tag.($scope !== null ? ' scope="'.$scope.'"' : '').($class !== null ? ' class="'.$class.'"' : '').'>'.e($content).'</'.$tag.'>';
    $classFor = fn (string $key): ?string => in_array($key, $numeric, true) ? 'is-numeric' : (in_array($key, $tabular, true) ? 'is-tabular' : null);
    $selectHead = $selectable ? '<th scope="col"><span class="sr-only">'.e(__('overlays.structured.select')).'</span></th>' : '';
    $headerCells = new \Illuminate\Support\HtmlString($selectHead.implode('', array_map(fn (string $key, mixed $label): string => $cell('th', $label, in_array($key, $numeric, true) ? 'is-numeric' : null, 'col'), array_keys($columns), $columns)));
    $rowCells = function (array $row) use ($columns, $cell, $classFor, $empty, $selectable, $name, $selected): \Illuminate\Support\HtmlString {
        $out = '';

        if ($selectable) {
            $label = trans('overlays.structured.select_row', ['row' => (string) ($row[array_key_first($columns)] ?? '')]);
            $out = '<td class="is-select">'.view('store.table.select-cell', ['name' => $name, 'value' => $row['id'], 'checked' => $selected === $row['id'], 'label' => $label])->render().'</td>';
        }

        foreach (array_keys($columns) as $index => $key) {
            $value = ($row[$key] ?? '') === '' ? $empty : $row[$key];
            $out .= $index === 0 ? $cell('th', $value, null, 'row') : $cell('td', $value, $classFor($key));
        }

        return new \Illuminate\Support\HtmlString($out);
    };
    // A row may bring its own attributes under the key _attributes; a selected row is marked.
    $rowStart = function (array $row) use ($selectable, $selected): \Illuminate\Support\HtmlString {
        $attributes = (string) new \Illuminate\View\ComponentAttributeBag(($row['_attributes'] ?? []) + ($selectable && $selected === ($row['id'] ?? null) ? ['data-selected' => ''] : []));

        return new \Illuminate\Support\HtmlString('<tr'.($attributes === '' ? '' : ' '.$attributes).'>');
    };
    $captionStart = new \Illuminate\Support\HtmlString($hideCaption ? '<caption class="sr-only">' : '<caption>');
@endphp

{{-- The one data table (design-system.md §8.6): a caption, column headers with scope, the first cell a row header, numbers aligned to the end, sideways scroll on a narrow screen. Every table is boxed by a hairline, a hairline separates the columns and the header row sits on the muted surface; with sticky the row headers stay put while it scrolls sideways; with selectable every row carries one radio of the group name. The look is the data-table class in app.css and store/ds2-commerce.css. --}}
@if ($rows !== [])
<div {{ $attributes->class('relative overflow-x-auto') }} tabindex="0" role="group" aria-label="{{ $caption }}"><table @class(['data-table', 'data-table-sticky' => $sticky])>{{ $captionStart }}{{ $caption }}</caption><thead><tr>{{ $headerCells }}</tr></thead><tbody>@foreach ($rows as $row){{ $rowStart($row) }}{{ $rowCells($row) }}</tr>@endforeach</tbody></table></div>
@elseif ($emptyMessage !== null)
{{-- Without rows nothing is drawn, unless emptyMessage gives the sentence that stands in for the table. --}}
<p {{ $attributes->class('type-body') }} data-table-empty>{{ $emptyMessage }}</p>
@endif
