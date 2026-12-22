@php
    use App\Support\Reports\Format;
    $total = array_sum(array_column($rows, 'value'));
@endphp
@if ($total > 0)
    <div class="tdash-stack">
        @foreach ($rows as $row)
            <span style="width: {{ round(100 * $row['value'] / $total, 1) }}%; background: {{ $row['color'] }}" title="{{ $row['label'] }}: {{ $row['value'] }}"></span>
        @endforeach
    </div>
    <div class="tdash-scroll"><table class="tdash-table tdash-table--inset">
        <thead><tr><th>{{ __('reports.dimensions.category') }}</th><th class="tdash-num">{{ __('reports.blocks.submissions') }}</th><th class="tdash-num">{{ __('reports.blocks.became_project') }}</th></tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td><span class="tdash-swatch-row"><i class="tdash-swatch" style="background: {{ $row['color'] }}"></i>{{ $row['label'] }}</span></td>
                    <td class="tdash-num">{{ $row['value'] }}</td>
                    <td class="tdash-num">{{ $row['closed'] }} <span class="tdash-help">({{ Format::percent($row['share']) }})</span></td>
                </tr>
            @endforeach
        </tbody>
    </table></div>
@else
    <p class="tdash-empty">{{ __('reports.empty') }}</p>
@endif
