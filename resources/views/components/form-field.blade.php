{{-- Uma pergunta do formulário do Contato, conforme o tipo definido no painel. --}}
@props(['field', 'formId'])
@use('App\Enums\FieldType')

@php
    $key = $field['key'];
    $name = "answers[{$key}]";
    $id = "f{$formId}-{$key}";
    $type = FieldType::tryFrom($field['type']);
    $required = (bool) $field['required'];
    $old = old("answers.{$key}");
    // Respostas em partes (faixa, mês e ano, várias opções) têm o erro numa das partes.
    $error = $errors->first("answers.{$key}") ?: $errors->first("answers.{$key}.*");
    $describedBy = $error ? "{$id}-error" : null;
    $isGrouped = in_array($type, [FieldType::Choice, FieldType::MultiChoice, FieldType::CheckboxList], true)
        || ($type === FieldType::Number && ($field['range'] ?? false))
        || ($type === FieldType::Date && ($field['date_mode'] ?? 'date') === 'month');
    $maxChoices = $type?->isMultiple() ? ($field['max_choices'] ?? null) : null;
    $oldList = is_array($old) ? $old : [];
@endphp

@if ($isGrouped)
    {{-- Várias entradas para uma pergunta: fieldset com a pergunta como legenda. --}}
    <fieldset
        class="field"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($maxChoices) data-max-choices="{{ $maxChoices }}" @endif
    >
        <legend class="field__label">
            {{ $field['label'] }}
            @unless ($required) <span class="field__optional">{{ __('forms.public.optional') }}</span> @endunless
            @if ($maxChoices) <span class="field__optional">{{ __('forms.public.max_choices', ['max' => $maxChoices]) }}</span> @endif
        </legend>

        @if ($type === FieldType::Choice || $type === FieldType::MultiChoice)
            <div class="choice-pills">
                @foreach ($field['options'] as $option)
                    <label class="choice-pill">
                        @if ($type === FieldType::Choice)
                            <input class="choice-pill__input" type="radio" name="{{ $name }}" value="{{ $option }}" @checked($old === $option) @required($required)>
                        @else
                            <input class="choice-pill__input" type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, $oldList, true))>
                        @endif
                        <span>{{ $option }}</span>
                    </label>
                @endforeach
            </div>
        @elseif ($type === FieldType::CheckboxList)
            <div class="field-checks">
                @foreach ($field['options'] as $option)
                    <label class="field-check">
                        <input type="checkbox" name="{{ $name }}[]" value="{{ $option }}" @checked(in_array($option, $oldList, true))>
                        <span>{{ $option }}</span>
                    </label>
                @endforeach
            </div>
        @elseif ($type === FieldType::Number)
            <div class="field-range">
                @foreach (['from' => __('forms.public.range_start'), 'to' => __('forms.public.range_end')] as $part => $partLabel)
                    <span class="field-range__label" aria-hidden="true">{{ $partLabel }}</span>
                    <x-form-number :field="$field" :name="$name.'['.$part.']'" :value="$oldList[$part] ?? null" :required="$required" :invalid="(bool) $error" :aria-label="$field['label'].' – '.$partLabel" />
                @endforeach
            </div>
        @else
            {{-- Mês e ano: dois selects (o input "month" não existe em todos os navegadores). --}}
            <div class="field-row field-row--pair">
                <select class="field__input" name="{{ $name }}[month]" aria-label="{{ __('forms.public.month') }}" @required($required) @if ($error) aria-invalid="true" @endif>
                    <option value="">{{ __('forms.public.month') }}</option>
                    @foreach (__('forms.public.months') as $index => $month)
                        <option value="{{ $index + 1 }}" @selected((string) ($oldList['month'] ?? '') === (string) ($index + 1))>{{ $month }}</option>
                    @endforeach
                </select>
                <select class="field__input" name="{{ $name }}[year]" aria-label="{{ __('forms.public.year') }}" @required($required) @if ($error) aria-invalid="true" @endif>
                    <option value="">{{ __('forms.public.year') }}</option>
                    @foreach (App\Support\Forms\FormAnswers::years($field['date_range'] ?? 'any') as $year)
                        <option value="{{ $year }}" @selected((string) ($oldList['year'] ?? '') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($error)
            <p class="field__error" id="{{ $describedBy }}">{{ $error }}</p>
        @endif
    </fieldset>
@elseif ($type === FieldType::Checkbox)
    <div class="field">
        <label class="field-check">
            <input type="checkbox" name="{{ $name }}" value="1" @checked($old) @required($required) @if ($describedBy) aria-describedby="{{ $describedBy }}" aria-invalid="true" @endif>
            <span>
                {{ $field['label'] }}
                @unless ($required) <span class="field__optional">{{ __('forms.public.optional') }}</span> @endunless
            </span>
        </label>
        @if ($error)
            <p class="field__error" id="{{ $describedBy }}">{{ $error }}</p>
        @endif
    </div>
@else
    <div class="field">
        <label class="field__label" for="{{ $id }}">
            {{ $field['label'] }}
            @unless ($required) <span class="field__optional">{{ __('forms.public.optional') }}</span> @endunless
        </label>

        @php
            $attributes = $attributes->merge([
                'id' => $id,
                'name' => $name,
                'class' => 'field__input',
                'required' => $required,
                'aria-invalid' => $error ? 'true' : null,
                'aria-describedby' => $describedBy,
            ]);
        @endphp

        @if ($type === FieldType::Select)
            <select {{ $attributes }}>
                <option value="" @selected($old === null || $old === '')>{{ __('forms.public.select_placeholder') }}</option>
                @foreach ($field['options'] as $option)
                    <option value="{{ $option }}" @selected($old === $option)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif ($type === FieldType::Textarea)
            <textarea {{ $attributes->merge(['rows' => 5, 'placeholder' => $field['placeholder']]) }}>{{ $old }}</textarea>
        @elseif ($type === FieldType::Number)
            <x-form-number :field="$field" :id="$id" :name="$name" :value="is_string($old) ? $old : null" :required="$required" :invalid="(bool) $error" :described-by="$describedBy" />
        @elseif ($type === FieldType::Date)
            <x-form-date
                :attributes="$attributes->merge(['value' => is_string($old) ? $old : null])"
                :label="$field['label']"
                :min="($field['date_range'] ?? 'any') === 'future' ? now()->toDateString() : null"
                :max="($field['date_range'] ?? 'any') === 'past' ? now()->toDateString() : null"
            />
        @else
            <input {{ $attributes->merge([
                'type' => match ($type) {
                    FieldType::Email => 'email',
                    FieldType::Tel => 'tel',
                    default => 'text',
                },
                'autocomplete' => match ($type) {
                    FieldType::Email => 'email',
                    FieldType::Tel => 'tel',
                    default => null,
                },
                'placeholder' => $field['placeholder'],
                'value' => is_string($old) ? $old : null,
            ]) }}>
        @endif

        @if ($error)
            <p class="field__error" id="{{ $describedBy }}">{{ $error }}</p>
        @endif
    </div>
@endif
