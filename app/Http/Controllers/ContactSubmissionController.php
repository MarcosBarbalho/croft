<?php

namespace App\Http\Controllers;

use App\Enums\FieldType;
use App\Http\Requests\StoreContactSubmissionRequest;
use App\Models\FormSubmission;
use App\Support\Value;
use Illuminate\Http\RedirectResponse;

/**
 * Recebe o formulário do Contato e guarda a resposta com uma cópia das perguntas
 * (chave, rótulo e valor), a categoria escolhida e a data do aceite (LGPD).
 */
class ContactSubmissionController extends Controller
{
    public function store(StoreContactSubmissionRequest $request): RedirectResponse
    {
        // Isca preenchida: robô. Mostra a tela de sucesso sem guardar nada.
        if ($request->isSpam()) {
            return to_route('contact')->with(ContactController::SUBMITTED_SESSION_KEY, '');
        }

        $choice = $request->choice();

        if ($choice === null) {
            return to_route('contact');
        }

        $answers = $request->validated('answers', []);
        $answers = is_array($answers) ? $answers : [];
        $data = [];

        foreach ($choice->form->fields() as $field) {
            $key = Value::string($field['key']);
            $data[] = [
                'key' => $key,
                'label' => Value::string($field['label']),
                'value' => self::value($field, $answers[$key] ?? null),
            ];
        }

        FormSubmission::create([
            'form_id' => $choice->form->id,
            'form_version' => $choice->form->version,
            'contact_category_id' => $choice->category?->id,
            'category_name' => $choice->name,
            'data' => $data,
            'ip' => $request->ip(),
            'consented_at' => now(),
        ]);

        return to_route('contact')->with(ContactController::SUBMITTED_SESSION_KEY, self::senderName($data, $choice->form->fields()));
    }

    /**
     * Caixa de marcar vira sim/não; o resto, texto sem espaços nas pontas (ou null).
     *
     * @param  array<string, mixed>  $field
     */
    private static function value(array $field, mixed $value): bool|string|null
    {
        if (($field['type'] ?? null) === FieldType::Checkbox->value) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return Value::nullableString(trim(Value::string($value)));
    }

    /**
     * Nome para a tela de sucesso: a primeira resposta de texto curto.
     *
     * @param  list<array{key: string, label: string, value: bool|string|null}>  $data
     * @param  list<array<string, mixed>>  $fields
     */
    private static function senderName(array $data, array $fields): string
    {
        foreach ($fields as $index => $field) {
            if (($field['type'] ?? null) === FieldType::Text->value && is_string($data[$index]['value'] ?? null)) {
                return $data[$index]['value'];
            }
        }

        return '';
    }
}
