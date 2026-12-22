{{-- Campo de número com a unidade ao lado (m², pavimentos, R$…), limites e passo do painel. --}}
@props(['field', 'name', 'value' => null, 'required' => false, 'invalid' => false, 'describedBy' => null])

@php
    $decimals = (bool) ($field['decimals'] ?? false);
    $unit = $field['unit'] ?? null;
@endphp

<span class="field-number">
    <input {{ $attributes->merge([
        'type' => 'number',
        'name' => $name,
        'class' => 'field__input',
        'value' => $value,
        'step' => $decimals ? 'any' : '1',
        'inputmode' => $decimals ? 'decimal' : 'numeric',
        'min' => $field['min'] ?? null,
        'max' => $field['max'] ?? null,
        'placeholder' => $field['placeholder'] ?? null,
        'required' => $required,
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $describedBy,
    ]) }}>
    @if ($unit)
        <span class="field-number__unit" aria-hidden="true">{{ $unit }}</span>
    @endif
</span>
