{{-- Barras empilhadas no tempo, cada série com sua cor (color), com legenda. --}}
@props(['series', 'height' => 220, 'label' => ''])
@php
    use App\Support\Reports\Format;
    use App\Support\Reports\Scale;
    $rows = $series[0]['rows'] ?? [];
    $count = max(1, count($rows));
    $totals = [];
    foreach ($rows as $i => $row) {
        $totals[$i] = array_sum(array_map(fn ($s) => (float) ($s['rows'][$i]['value'] ?? 0), $series));
    }
    [$max, $step] = Scale::nice($totals === [] ? 0 : max($totals));
    $width = 800; $left = 36; $right = 8; $top = 8; $bottom = 24;
    $plotW = $width - $left - $right; $plotH = $height - $top - $bottom; $slot = $plotW / $count;
    $y = fn (float $v) => $top + $plotH * (1 - $v / $max);
    $labelEvery = max(1, (int) ceil($count / 12));
@endphp
<div class="tdash-legend">
    @foreach ($series as $item)
        <span><i class="tdash-swatch" style="background: {{ $item['color'] }}"></i>{{ $item['label'] }}</span>
    @endforeach
</div>
<div class="tdash-scroll"><svg style="--chart-min: {{ $width * .8 }}px" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $label }}">
    @for ($tick = 0; $tick <= $max + 1e-9; $tick += $step)
        <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="tdash-grid-line" />
        <text x="{{ $left - 6 }}" y="{{ $y($tick) + 4 }}" text-anchor="end" class="tdash-axis">{{ Format::value($tick, 'count') }}</text>
    @endfor
    @foreach ($rows as $i => $row)
        @php $acc = 0; @endphp
        @foreach ($series as $item)
            @php $value = (float) ($item['rows'][$i]['value'] ?? 0); @endphp
            @if ($value > 0)
                <rect x="{{ $left + $slot * $i + $slot * .2 }}" y="{{ $y($acc + $value) }}" width="{{ $slot * .6 }}" height="{{ $y($acc) - $y($acc + $value) }}" fill="{{ $item['color'] }}" stroke="var(--tdash-gap)" stroke-width="2"><title>{{ $row['label'] }} · {{ $item['label'] }}: {{ Format::value($value, 'count') }}</title></rect>
                @php $acc += $value; @endphp
            @endif
        @endforeach
        @if ($i % $labelEvery === 0)
            <text x="{{ $left + $slot * $i + $slot / 2 }}" y="{{ $height - 6 }}" text-anchor="middle" class="tdash-axis">{{ $row['label'] }}</text>
        @endif
    @endforeach
</svg></div>
