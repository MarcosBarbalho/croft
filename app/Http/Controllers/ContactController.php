<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use App\Support\Value;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Contato: formulário de triagem (etapa de triagem) ou, depois do envio, a tela de sucesso.
 */
class ContactController extends Controller
{
    public const string SUBMITTED_SESSION_KEY = 'contact.submitted_name';

    public function __invoke(Request $request): View
    {
        $sections = Page::sectionsFor(SitePage::Contact);
        $submittedName = $request->session()->get(self::SUBMITTED_SESSION_KEY);

        return view('pages.contact', [
            'intro' => $sections['intro'],
            'success' => $sections['success'],
            // Nome de quem acabou de enviar (o envio grava na sessão e redireciona para cá).
            'submittedName' => is_string($submittedName) ? Value::nullableString(trim($submittedName)) : null,
            'wasSubmitted' => $submittedName !== null,
        ]);
    }
}
