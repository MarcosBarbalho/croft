{{-- Dia da semana × hora; uma cor, que se afasta do fundo conforme o valor (vale nos dois temas). --}}
@props(['matrix', 'unit' => ''])
@php
    $max = 0;
    foreach ($matrix as $row) { foreach ($row as $value) { $max = max($max, $value); } }
    $mix = fn (float $t): string => 'color-mix(in srgb, var(--tdash-heat-high) '.round($t * 100).'%, var(--tdash-heat-low))';
@endphp
<div class="tdash-heat" role="img" aria-label="{{ __('reports.traffic.heatmap') }}">
    <span></span>
    @for ($hour = 0; $hour < 24; $hour++)
        <span class="tdash-heat__label">{{ $hour % 3 === 0 ? $hour.'h' : '' }}</span>
    @endfor
    @for ($day = 0; $day < 7; $day++)
        <span class="tdash-heat__label">{{ __("reports.weekdays.{$day}") }}</span>
        @for ($hour = 0; $hour < 24; $hour++)
            @php $value = $matrix[(string) $day][(string) $hour] ?? 0; @endphp
            <span class="tdash-heat__cell" style="background: {{ $mix($max > 0 ? $value / $max : 0) }}" title="{{ __("reports.weekdays.{$day}") }}, {{ sprintf('%02dh', $hour) }}: {{ $value }} {{ $unit }}"></span>
        @endfor
    @endfor
</div>
<div class="tdash-help" style="display: flex; gap: .5rem; align-items: center;">
    {{ __('reports.traffic.less') }}
    @foreach ([0, .2, .4, .6, .8, 1] as $step)
        <i class="tdash-swatch" style="background: {{ $mix($step) }}"></i>
    @endforeach
    {{ __('reports.traffic.more') }}
</div>
