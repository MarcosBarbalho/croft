{{-- Uma pergunta do formulário do Contato, conforme o tipo definido no painel. --}}
@props(['field', 'formId'])

@php
    $key = $field['key'];
    $name = "answers[{$key}]";
    $id = "f{$formId}-{$key}";
    $type = App\Enums\FieldType::tryFrom($field['type']);
    $required = (bool) $field['required'];
    $old = old("answers.{$key}");
    $error = $errors->first("answers.{$key}");
    $describedBy = $error ? "{$id}-error" : null;
@endphp

@if ($type === App\Enums\FieldType::Choice)
    <fieldset class="field" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        <legend class="field__label">
            {{ $field['label'] }}
            @unless ($required) <span class="field__optional">{{ __('forms.public.optional') }}</span> @endunless
        </legend>
        <div class="choice-pills">
            @foreach ($field['options'] as $option)
                <label class="choice-pill">
                    <input class="choice-pill__input" type="radio" name="{{ $name }}" value="{{ $option }}" @checked($old === $option) @required($required)>
                    <span>{{ $option }}</span>
                </label>
            @endforeach
        </div>
        @if ($error)
            <p class="field__error" id="{{ $describedBy }}">{{ $error }}</p>
        @endif
    </fieldset>
@elseif ($type === App\Enums\FieldType::Checkbox)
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

        @if ($type === App\Enums\FieldType::Select)
            <select {{ $attributes }}>
                <option value="" @selected($old === null || $old === '')>{{ __('forms.public.select_placeholder') }}</option>
                @foreach ($field['options'] as $option)
                    <option value="{{ $option }}" @selected($old === $option)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif ($type === App\Enums\FieldType::Textarea)
            <textarea {{ $attributes->merge(['rows' => 5, 'placeholder' => $field['placeholder']]) }}>{{ $old }}</textarea>
        @else
            <input {{ $attributes->merge([
                'type' => match ($type) {
                    App\Enums\FieldType::Email => 'email',
                    App\Enums\FieldType::Tel => 'tel',
                    default => 'text',
                },
                'autocomplete' => match ($type) {
                    App\Enums\FieldType::Email => 'email',
                    App\Enums\FieldType::Tel => 'tel',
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
