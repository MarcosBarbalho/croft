@php
    use App\Support\Reports\Format;
    use App\Support\Reports\Reports;
    $visitorTotal = array_sum(array_column($rows, 'visitors'));
    $submissionTotal = array_sum(array_column($rows, 'submissions'));
@endphp
<div class="tdash-scroll"><table class="tdash-table tdash-table--inset">
    <thead><tr><th>{{ __('reports.dimensions.device') }}</th><th class="tdash-num">{{ __('reports.metrics.visitors') }}</th><th class="tdash-num">{{ __('reports.blocks.submissions') }}</th><th class="tdash-num">{{ __('reports.metrics.conversion') }}</th></tr></thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row['label'] }}</td>
                <td class="tdash-num">{{ Format::percent(Reports::ratio($row['visitors'], $visitorTotal)) }}</td>
                <td class="tdash-num">{{ Format::percent(Reports::ratio($row['submissions'], $submissionTotal)) }}</td>
                <td class="tdash-num">{{ Format::percent($row['conversion']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table></div>
