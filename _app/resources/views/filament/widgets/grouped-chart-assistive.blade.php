<table>
    <caption>{{ $caption }}</caption>
    <thead>
        <tr>
            <th scope="col">{{ __('admin_reports.chart.category') }}</th>
            @foreach ($series as $label)
                <th scope="col">{{ $label }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $category => $values)
            <tr>
                <th scope="row">{{ $category }}</th>
                @foreach ($series as $label)
                    <td>{{ $values[$label] ?? '—' }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
