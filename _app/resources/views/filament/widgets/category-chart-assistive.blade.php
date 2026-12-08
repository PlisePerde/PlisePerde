<table>
    <caption>{{ $caption }}</caption>
    <thead>
        <tr>
            <th scope="col">{{ __('admin_reports.chart.category') }}</th>
            <th scope="col">{{ $seriesLabel }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $name => $value)
            <tr>
                <th scope="row">{{ $name }}</th>
                <td>{{ $value }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
