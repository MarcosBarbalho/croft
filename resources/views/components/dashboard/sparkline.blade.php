{{-- Tendência em miniatura, sem eixos: decorativa, o número ao lado é o que se lê. --}}
@props(['rows'])
@php
    $values = array_map(fn ($row) => (float) ($row['value'] ?? 0), $rows);
    $max = $values === [] ? 0 : max($values);
    $last = max(1, count($values) - 1);
    $points = collect($values)->map(fn ($v, $i) => round(96 * $i / $last, 1).','.round(30 - ($max > 0 ? 26 * $v / $max : 0), 1))->implode(' ');
@endphp
@if (count($values) > 1)
    <svg class="tdash-spark" viewBox="0 0 96 32" preserveAspectRatio="none" aria-hidden="true">
        <polyline points="{{ $points }}" fill="none" stroke="var(--primary-400, #7aa2c7)" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
    </svg>
@endif
