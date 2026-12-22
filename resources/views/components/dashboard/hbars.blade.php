{{-- Barras horizontais com rótulo e valor (uma cor: magnitude). --}}
@props(['rows', 'format' => 'count', 'max' => null])
@php
    $top = $max ?? max(array_map(fn ($row) => (float) ($row['value'] ?? 0), $rows) ?: [0]);
@endphp
@forelse ($rows as $row)
    <div class="tdash-hbar">
        <span title="{{ $row['label'] }}">{{ $row['label'] }}</span>
        <span class="tdash-track"><span style="width: {{ $top > 0 ? round(100 * (float) ($row['value'] ?? 0) / $top, 1) : 0 }}%"></span></span>
        <span class="tdash-num">{{ \App\Support\Reports\Format::value($row['value'], $format) }}</span>
    </div>
@empty
    <p class="tdash-empty">{{ __('reports.empty') }}</p>
@endforelse
