{{--
    Formulário do Contato. Com categorias, o visitante escolhe uma (links "?tipo=",
    que funcionam sem JS) e o Alpine mostra o formulário dela sem recarregar. Cada
    formulário aparece uma vez, mesmo servindo a várias categorias; os que não estão
    em uso ficam desabilitados e não são enviados.
--}}
@props(['choices', 'forms', 'selected', 'formByChoice', 'texts'])

@php
    $hasChoices = $choices !== [];
    $activeFormId = $hasChoices ? $selected?->form->id : array_key_first($forms);
    $turnstileSiteKey = App\Rules\Turnstile::isEnabled() ? config('services.turnstile.site_key') : null;
@endphp

<form
    class="form-card contact-form"
    method="POST"
    action="{{ route('contact.store') }}"
    @if ($hasChoices) x-data="contactForm(@js($selected?->slug), @js($formByChoice))" @endif
>
    @csrf

    @if ($errors->any())
        <p class="form-alert" role="alert">{{ $errors->first('form') ?: __('forms.public.has_errors') }}</p>
    @endif

    @if ($hasChoices)
        <div class="form-step">
            <p class="form-step__title" id="contact-category-label">{{ $texts['category_question'] }}</p>
            <input type="hidden" name="category" value="{{ $selected?->slug }}" x-bind:value="category">
            <div class="choice-pills" role="group" aria-labelledby="contact-category-label">
                @foreach ($choices as $choice)
                    <a
                        class="choice-pill"
                        href="{{ route('contact', ['tipo' => $choice->slug]) }}"
                        aria-current="{{ $selected?->slug === $choice->slug ? 'true' : 'false' }}"
                        x-bind:aria-current="category === @js($choice->slug) ? 'true' : 'false'"
                        x-on:click.prevent="choose(@js($choice->slug))"
                    >{{ $choice->name }}</a>
                @endforeach
            </div>
            @error('category')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </div>
    @endif

    @foreach ($forms as $formId => $form)
        {{-- Desabilitado = não é validado nem enviado; o Alpine liga só o da categoria escolhida. --}}
        <fieldset
            class="contact-form__questions"
            data-form="{{ $formId }}"{{ $formId !== $activeFormId ? ' disabled hidden' : '' }}
            @if ($hasChoices)
                x-bind:disabled="formId !== {{ $formId }}"
                x-bind:hidden="formId !== {{ $formId }}"
            @endif
        >
            @foreach ($form->groups as $group)
                <fieldset class="form-group">
                    <legend class="form-group__title">
                        <span class="form-group__number" aria-hidden="true">{{ $loop->iteration }}</span>
                        {{ $group['title'] }}
                    </legend>

                    @foreach (App\Support\Forms\FormFields::rows($group['fields']) as $row)
                        <div @class(['field-row', 'field-row--pair' => count($row) === 2])>
                            @foreach ($row as $field)
                                <x-form-field :field="$field" :form-id="$formId" />
                            @endforeach
                        </div>
                    @endforeach
                </fieldset>
            @endforeach
        </fieldset>
    @endforeach

    <div
        @class(['contact-form__footer', 'is-pending' => $activeFormId === null])
        @if ($hasChoices) x-bind:class="{ 'is-pending': formId === null }" @endif
    >
        {{-- Isca para robôs: escondida de pessoas e leitores de tela. --}}
        <div class="honeypot" aria-hidden="true">
            <label>{{ __('forms.public.honeypot_label') }}
                <input type="text" name="{{ App\Http\Requests\StoreContactSubmissionRequest::HONEYPOT }}" tabindex="-1" autocomplete="off">
            </label>
        </div>

        <div>
            <label class="field-check">
                <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                <span>{!! __('forms.public.consent', ['link' => '<a href="'.e(route('privacy')).'">'.e(__('forms.public.privacy_link')).'</a>']) !!}</span>
            </label>
            @error('consent')
                <p class="field__error">{{ $message }}</p>
            @enderror
        </div>

        @if ($turnstileSiteKey)
            <div>
                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="dark" data-language="pt-br"></div>
                @error(App\Http\Requests\StoreContactSubmissionRequest::TURNSTILE)
                    <p class="field__error">{{ $message }}</p>
                @enderror
            </div>
            @once
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endonce
        @endif

        <button type="submit" class="button button--large contact-form__submit">{{ $texts['submit_label'] }}</button>

        @if ($texts['form_note'] ?? null)
            <p class="form-note">{{ $texts['form_note'] }}</p>
        @endif
    </div>
</form>
