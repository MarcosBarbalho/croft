<?php

namespace App\Http\Requests;

use App\Enums\FieldType;
use App\Rules\Turnstile;
use App\Support\Forms\ContactChoice;
use App\Support\Forms\ContactForms;
use App\Support\Value;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Envio do formulário do Contato. As regras saem da definição do formulário da
 * categoria escolhida (obrigatoriedade, email, telefone, opções da lista).
 */
class StoreContactSubmissionRequest extends FormRequest
{
    /** Campo-isca escondido: só robôs preenchem. */
    public const string HONEYPOT = 'website';

    public const string TURNSTILE = 'cf-turnstile-response';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Robôs que caem na isca não são validados: o controller finge sucesso.
     */
    public function isSpam(): bool
    {
        return filled($this->input(self::HONEYPOT));
    }

    public function choice(): ?ContactChoice
    {
        return app(ContactForms::class)->resolve(Value::nullableString($this->input('category')));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        $choices = app(ContactForms::class)->choices();
        $rules = [
            'category' => $choices === [] ? ['nullable'] : ['required', 'string', Rule::in(array_map(fn (ContactChoice $choice): string => $choice->slug, $choices))],
            'answers' => ['array'],
            'consent' => ['accepted'],
        ];

        foreach ($this->choice()?->form->fields() ?? [] as $field) {
            $rules['answers.'.Value::string($field['key'])] = self::fieldRules($field);
        }

        $secretKey = config('services.turnstile.secret_key');

        if (Turnstile::isEnabled() && is_string($secretKey)) {
            $rules[self::TURNSTILE] = [new Turnstile($secretKey, $this->ip())];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (['required', 'accepted', 'email', 'in', 'max', 'regex', 'string'] as $rule) {
            $messages[$rule] = __("forms.public.validation.{$rule}");
        }

        return [
            ...$messages,
            'category.required' => __('forms.public.validation.category'),
            'category.in' => __('forms.public.validation.category'),
            'consent.accepted' => __('forms.public.validation.consent'),
        ];
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<mixed>
     */
    private static function fieldRules(array $field): array
    {
        $type = FieldType::tryFrom(Value::string($field['type'] ?? null));
        $required = (bool) ($field['required'] ?? false);

        if ($type === FieldType::Checkbox) {
            return $required ? ['accepted'] : ['nullable', 'boolean'];
        }

        $rules = [$required ? 'required' : 'nullable', 'string'];

        return [...$rules, ...match ($type) {
            FieldType::Email => ['email', 'max:255'],
            FieldType::Tel => ['max:30', 'regex:/^[0-9\s()+.\-]{8,30}$/'],
            FieldType::Textarea => ['max:5000'],
            FieldType::Select, FieldType::Choice => [Rule::in(is_array($field['options'] ?? null) ? $field['options'] : [])],
            default => ['max:255'],
        }];
    }
}
