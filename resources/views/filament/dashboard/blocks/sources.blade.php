@php
    use App\Support\Reports\Format;
    $maxVisitors = max(array_column($rows, 'visitors') ?: [0]);
@endphp
<div class="tdash-scroll"><table class="tdash-table tdash-table--inset">
    <thead><tr><th>{{ __('reports.dimensions.source') }}</th><th class="tdash-num">{{ __('reports.metrics.visitors') }}</th><th style="width: 25%"><span class="sr-only-dash">%</span></th><th class="tdash-num">{{ __('reports.blocks.submissions') }}</th><th class="tdash-num">{{ __('reports.metrics.conversion') }}</th><th class="tdash-num">{{ __('reports.metrics.closed') }}</th></tr></thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row['label'] }}</td>
                <td class="tdash-num">{{ Format::value($row['visitors'], 'count') }}</td>
                <td><div class="tdash-inline-bar"><span style="width: {{ $maxVisitors > 0 ? round(100 * $row['visitors'] / $maxVisitors, 1) : 0 }}%"></span></div></td>
                <td class="tdash-num">{{ $row['submissions'] }}</td>
                <td class="tdash-num">{{ Format::percent($row['conversion']) }}</td>
                <td class="tdash-num">{{ $row['closed'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table></div>
