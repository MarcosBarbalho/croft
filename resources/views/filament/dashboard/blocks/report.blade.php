{{-- Quadro montado sobre o motor: medida × divisão no formato escolhido. --}}
@if ($filters !== '')
    <p class="tdash-help" style="margin-top: -.5rem">{{ __('reports.blocks.only', ['filters' => $filters]) }}</p>
@endif
@if ($block->format === 'number')
    <div class="tdash-big">{{ \App\Support\Reports\Format::value($total, $format) }}</div>
@elseif ($rows === [])
    <p class="tdash-empty">{{ __($block->dimension === \App\Enums\ReportDimension::Answer ? 'reports.blocks.no_answers' : 'reports.empty') }}</p>
@elseif ($block->format === 'table')
    <div class="tdash-scroll tdash-scroll--tall"><table class="tdash-table tdash-table--inset">
        <thead><tr><th>{{ $block->dimension?->getLabel() }}</th><th class="tdash-num">{{ $block->metric?->getLabel() }}</th></tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr><td>{{ $row['label'] }}</td><td class="tdash-num">{{ \App\Support\Reports\Format::value($row['value'], $format) }}</td></tr>
            @endforeach
        </tbody>
    </table></div>
@elseif ($block->dimension?->isTime() && count($rows) > 12)
    <x-dashboard.time-chart :rows="$rows" type="bars" :width="$block->size >= 6 ? 800 : 460" :format="$format" :label="$block->title()" />
@elseif ($block->format === 'columns' && count($rows) <= 12)
    <x-dashboard.columns :rows="$rows" :format="$format" />
@else
    <x-dashboard.hbars :rows="$rows" :format="$format" />
@endif
