@php
    use App\Support\Reports\Format;
    use App\Support\Reports\Reports;
@endphp
@foreach ($steps as $i => $step)
    <div class="tdash-hbar">
        <span title="{{ $step['label'] }}">{{ $step['label'] }}</span>
        <span class="tdash-track"><span style="width: {{ $steps[0]['value'] > 0 ? min(100, max(1, round(100 * $step['value'] / $steps[0]['value'], 1))) : 0 }}%"></span></span>
        <span class="tdash-num">{{ Format::value($step['value'], 'count') }}</span>
        @if ($i > 0)
            <span class="tdash-funnel-step">{{ __('reports.funnel.step', ['percent' => Format::percent(Reports::ratio($step['value'], $steps[$i - 1]['value']))]) }}</span>
        @endif
    </div>
@endforeach
