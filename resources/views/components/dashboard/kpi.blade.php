@props(['kpi', 'note' => null, 'series' => [], 'ignored' => null])
@php
    use App\Support\Reports\Format;
    $change = $kpi['change'];
    $info = $kpi['metric']->info();
    $info['read'] .= ' '.__('dashboard-info.comparison');
    $higherIsBetter = $kpi['metric']->higherIsBetter();
    $tone = match (true) {
        $change === null, $change == 0, $higherIsBetter === null => '',
        ($change > 0) === $higherIsBetter => 'tdash-good',
        default => 'tdash-bad',
    };
@endphp
<div class="tdash-card tdash-kpi">
    <span class="tdash-title">
        <span class="tdash-kpi__label">{{ $kpi['metric']->getLabel() }}</span>
        <x-dashboard.info :title="$kpi['metric']->getLabel()" :info="$info" />
    </span>
    <span class="tdash-kpi__row">
        <span class="tdash-kpi__value">{{ Format::metric($kpi['metric'], $kpi['value']) }}</span>
        <x-dashboard.sparkline :rows="$series" />
    </span>
    <span class="tdash-kpi__note">
        @if ($change !== null)
            <span class="{{ $tone }}">{{ Format::change($change) }}</span>
            {{ __('reports.vs_previous') }}
        @else
            {{ $note ?? __('reports.no_comparison') }}
        @endif
    </span>
    @if ($ignored)
        <span class="tdash-help tdash-ignored">{{ $ignored }}</span>
    @endif
</div>
