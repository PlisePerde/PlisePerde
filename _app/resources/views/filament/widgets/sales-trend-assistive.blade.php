<table>
    <caption>{{ $caption }}</caption>
    <thead>
        <tr>
            <th scope="col">{{ __('order_ops.trend.day') }}</th>
            <th scope="col">{{ __('admin_dashboard.trend.turnover') }}</th>
            <th scope="col">{{ __('admin_dashboard.trend.orders') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <th scope="row">{{ $row['day'] }}</th>
                <td>{{ $row['turnover'] }}</td>
                <td>{{ $row['orders'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
