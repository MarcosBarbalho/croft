{{-- Colunas verticais com valor em cima e rótulo embaixo, para poucas divisões. --}}
@props(['rows', 'format' => 'count'])
@php
    $top = max(array_map(fn ($row) => (float) ($row['value'] ?? 0), $rows) ?: [0]);
@endphp
<div class="tdash-cols">
    @foreach ($rows as $row)
        <div class="tdash-col">
            <span class="tdash-col__value">{{ \App\Support\Reports\Format::value($row['value'], $format) }}</span>
            <span class="tdash-col__bar" style="height: {{ $top > 0 ? round(100 * (float) ($row['value'] ?? 0) / $top) : 0 }}px"></span>
            <span class="tdash-col__label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
        </div>
    @endforeach
</div>
