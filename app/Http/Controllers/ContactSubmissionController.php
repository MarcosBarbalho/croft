<?php

namespace App\Http\Controllers;

use App\Enums\BlockReason;
use App\Enums\FieldType;
use App\Http\Requests\StoreContactSubmissionRequest;
use App\Models\BlockedSubmission;
use App\Models\FormSubmission;
use App\Support\Analytics\Visitor;
use App\Support\Analytics\VisitOrigin;
use App\Support\Forms\FormAnswers;
use App\Support\Notifications\SubmissionNotices;
use App\Support\Value;
use Illuminate\Http\RedirectResponse;

/**
 * Recebe o formulário do Contato e guarda a resposta com uma cópia das perguntas
 * (chave, rótulo e valor), a categoria escolhida e a data do aceite (LGPD). Só
 * entram as perguntas que apareceram para o visitante (lógica condicional). A
 * origem (de onde veio, por onde entrou, páginas vistas) sai das visitas do dia.
 */
class ContactSubmissionController extends Controller
{
    public function store(StoreContactSubmissionRequest $request): RedirectResponse
    {
        // Isca preenchida: robô. Mostra a tela de sucesso sem guardar nada.
        if ($request->isSpam()) {
            BlockedSubmission::record(BlockReason::Honeypot, $request);

            return to_route('contact')->with(ContactController::SUBMITTED_SESSION_KEY, '');
        }

        $choice = $request->choice();

        if ($choice === null) {
            return to_route('contact');
        }

        $answers = $request->validated('answers', []);
        $answers = is_array($answers) ? $answers : [];
        $data = [];

        $fields = $request->visibleFields();

        foreach ($fields as $field) {
            $key = Value::string($field['key']);
            $data[] = [
                'key' => $key,
                'label' => Value::string($field['label']),
                'value' => FormAnswers::value($field, $answers[$key] ?? null),
            ];
        }

        $submission = FormSubmission::create([
            'form_id' => $choice->form->id,
            'form_version' => $choice->form->version,
            'contact_category_id' => $choice->category?->id,
            'category_name' => $choice->name,
            'data' => $data,
            'ip' => $request->ip(),
            'consented_at' => now(),
            ...VisitOrigin::for(Visitor::hash($request)),
        ]);

        // O pedido já está guardado: um problema nos avisos nunca vira erro para o visitante.
        rescue(fn () => SubmissionNotices::dispatch($submission), report: true);

        return to_route('contact')->with(ContactController::SUBMITTED_SESSION_KEY, self::senderName($data, $fields));
    }

    /**
     * Nome para a tela de sucesso: a primeira resposta de texto curto.
     *
     * @param  list<array{key: string, label: string, value: bool|string|list<string>|null}>  $data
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
