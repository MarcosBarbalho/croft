<?php

namespace App\Http\Requests;

use App\Enums\BlockReason;
use App\Models\BlockedSubmission;
use App\Rules\Turnstile;
use App\Support\Forms\ContactChoice;
use App\Support\Forms\ContactForms;
use App\Support\Forms\FormAnswers;
use App\Support\Forms\FormConditions;
use App\Support\Value;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Envio do formulário do Contato. As regras saem da definição do formulário da
 * categoria escolhida (App\Support\Forms\FormAnswers). Perguntas escondidas pelas
 * condições não são validadas nem guardadas.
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

        foreach ($this->visibleFields() as $field) {
            $rules = [...$rules, ...FormAnswers::rules($field, 'answers.'.Value::string($field['key']))];
        }

        $secretKey = config('services.turnstile.secret_key');

        if (Turnstile::isEnabled() && is_string($secretKey)) {
            $rules[self::TURNSTILE] = [new Turnstile($secretKey, $this->ip())];
        }

        return $rules;
    }

    /**
     * Turnstile recusado conta como envio barrado (estatística da proteção).
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($validator->errors()->has(self::TURNSTILE)) {
            BlockedSubmission::record(BlockReason::Turnstile, $this);
        }

        parent::failedValidation($validator);
    }

    /**
     * Perguntas do formulário escolhido que aparecem com as respostas enviadas.
     *
     * @return list<array<string, mixed>>
     */
    public function visibleFields(): array
    {
        $answers = $this->input('answers');

        return FormConditions::visibleFields($this->choice()->form->groups ?? [], is_array($answers) ? $answers : []);
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        $messages = [];
        $rules = ['required', 'required_with', 'accepted', 'email', 'in', 'max', 'min', 'between', 'regex', 'string', 'numeric', 'integer', 'array', 'date_format', 'after_or_equal', 'before_or_equal'];

        foreach ($rules as $rule) {
            /** @var string|array<string, string> $message */
            $message = __("forms.public.validation.{$rule}");
            $messages[$rule] = $message;
        }

        return [
            ...$messages,
            'category.required' => __('forms.public.validation.category'),
            'category.in' => __('forms.public.validation.category'),
            'consent.accepted' => __('forms.public.validation.consent'),
        ];
    }
}
