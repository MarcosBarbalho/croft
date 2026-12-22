{{--
    Data em dd/mm/aaaa com calendário em português. O input "date" do navegador segue o
    idioma do navegador, não o do site. Sem JS, continua sendo um campo de texto.
--}}
@props(['label', 'min' => null, 'max' => null])

@php
    $options = [
        'min' => $min,
        'max' => $max,
        'months' => __('forms.public.months'),
        'messages' => [
            'invalid' => __('forms.public.validation.date_format'),
            'min' => __('forms.public.validation.after_or_equal'),
            'max' => __('forms.public.validation.before_or_equal'),
        ],
    ];
@endphp

<div class="field-date" x-data="dateField(@js($options))" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
    <input {{ $attributes->merge([
        'type' => 'text',
        'inputmode' => 'numeric',
        'autocomplete' => 'off',
        'maxlength' => 10,
        'placeholder' => __('forms.public.date_placeholder'),
    ]) }} x-ref="input" x-on:input="mask($event)" x-on:change="validate()">
    <button class="field-date__toggle" type="button" aria-label="{{ __('forms.public.calendar.open', ['label' => $label]) }}" x-on:click="toggle()" x-bind:aria-expanded="open ? 'true' : 'false'">
        <x-heroicon-o-calendar aria-hidden="true" />
    </button>

    <div class="calendar" role="dialog" aria-label="{{ __('forms.public.calendar.title') }}" style="display: none" x-show="open" x-trap="open">
        <div class="calendar__header">
            <button type="button" aria-label="{{ __('forms.public.calendar.previous_year') }}" x-on:click="move(-12)"><x-heroicon-o-chevron-double-left aria-hidden="true" /></button>
            <button type="button" aria-label="{{ __('forms.public.calendar.previous_month') }}" x-on:click="move(-1)"><x-heroicon-o-chevron-left aria-hidden="true" /></button>
            <span class="calendar__month" aria-live="polite" x-text="title"></span>
            <button type="button" aria-label="{{ __('forms.public.calendar.next_month') }}" x-on:click="move(1)"><x-heroicon-o-chevron-right aria-hidden="true" /></button>
            <button type="button" aria-label="{{ __('forms.public.calendar.next_year') }}" x-on:click="move(12)"><x-heroicon-o-chevron-double-right aria-hidden="true" /></button>
        </div>
        <div class="calendar__grid">
            @foreach (__('forms.public.calendar.weekdays') as $weekday)
                <span class="calendar__weekday" aria-hidden="true">{{ $weekday }}</span>
            @endforeach
            <template x-for="day in days" x-bind:key="day.iso">
                <button
                    class="calendar__day"
                    type="button"
                    x-text="day.number"
                    x-bind:style="day.column && { gridColumnStart: day.column }"
                    x-bind:disabled="day.disabled"
                    x-bind:aria-label="day.label"
                    x-bind:aria-pressed="day.selected ? 'true' : 'false'"
                    x-bind:aria-current="day.today ? 'date' : null"
                    x-on:click="choose(day)"
                ></button>
            </template>
        </div>
    </div>
</div>
