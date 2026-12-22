{{-- Série no tempo em SVG: linha com área (type=line) ou barras. Em cartões estreitos,
     passe um width menor para o texto não encolher. Dicas no hover via <title>. --}}
@props(['rows', 'type' => 'line', 'width' => 800, 'height' => 180, 'markers' => [], 'format' => 'count', 'label' => ''])
@php
    use App\Support\Reports\Format;
    use App\Support\Reports\Scale;
    $left = 40; $right = 8; $top = 14; $bottom = 24;
    $count = max(1, count($rows));
    $values = array_map(fn ($row) => (float) ($row['value'] ?? 0), $rows);
    [$max, $step] = Scale::nice($values === [] ? 0 : max($values));
    $plotW = $width - $left - $right; $plotH = $height - $top - $bottom;
    $slot = $plotW / $count;
    $x = fn (int $i) => $type === 'line' ? $left + ($count === 1 ? $plotW / 2 : $plotW * $i / ($count - 1)) : $left + $slot * $i + $slot / 2;
    $y = fn (float $v) => $top + $plotH * (1 - $v / $max);
    $labelEvery = max(1, (int) ceil($count / ($width / 100)));
    $markerKeys = collect($markers)->groupBy('key');
    $keys = array_column($rows, 'key');
@endphp
<div class="tdash-scroll"><svg style="--chart-min: {{ $width * .8 }}px" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $label }}">
    @for ($tick = 0; $tick <= $max + 1e-9; $tick += $step)
        <line x1="{{ $left }}" x2="{{ $width - $right }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" class="tdash-grid-line" />
        <text x="{{ $left - 6 }}" y="{{ $y($tick) + 4 }}" text-anchor="end" class="tdash-axis">{{ Format::value($tick, $format === 'percent' ? 'percent' : ($format === 'money' ? 'money' : 'count')) }}</text>
    @endfor
    @if ($type === 'line' && $rows !== [])
        @php
            $points = collect($values)->map(fn ($v, $i) => round($x($i), 1).','.round($y($v), 1))->implode(' ');
        @endphp
        <path d="M{{ round($x(0), 1) }},{{ $y(0) }} L{{ str_replace(' ', ' L', $points) }} L{{ round($x($count - 1), 1) }},{{ $y(0) }} Z" fill="var(--primary-400, #7aa2c7)" fill-opacity=".14" />
        <polyline points="{{ $points }}" fill="none" stroke="var(--primary-400, #7aa2c7)" stroke-width="2" stroke-linejoin="round" />
    @endif
    @foreach ($rows as $i => $row)
        @if ($type === 'bars')
            @php $h = max(0, $y(0) - $y($values[$i])); @endphp
            <rect x="{{ $x($i) - $slot * .32 }}" y="{{ $y($values[$i]) }}" width="{{ $slot * .64 }}" height="{{ $h }}" rx="3" fill="var(--primary-400, #7aa2c7)"><title>{{ $row['label'] }} · {{ Format::value($row['value'], $format) }}</title></rect>
        @else
            <circle cx="{{ $x($i) }}" cy="{{ $y($values[$i]) }}" r="9" fill="transparent"><title>{{ $row['label'] }} · {{ Format::value($row['value'], $format) }}</title></circle>
        @endif
        @if ($i % $labelEvery === 0)
            <text x="{{ $x($i) }}" y="{{ $height - 6 }}" text-anchor="middle" class="tdash-axis">{{ $row['label'] }}</text>
        @endif
    @endforeach
    @foreach ($markerKeys as $key => $posts)
        @php $index = array_search($key, $keys, true); @endphp
        @if ($index !== false)
            <line x1="{{ $x($index) }}" x2="{{ $x($index) }}" y1="{{ $top }}" y2="{{ $y(0) }}" class="tdash-marker" />
            <circle cx="{{ $x($index) }}" cy="{{ $top }}" r="4" fill="currentColor"><title>{{ $posts->pluck('title')->implode(' · ') }}</title></circle>
        @endif
    @endforeach
</svg></div>
