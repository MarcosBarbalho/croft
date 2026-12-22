<?php

namespace App\Http\Controllers;

use App\Enums\SitePage;
use App\Models\Page;
use App\Support\Forms\ContactChoice;
use App\Support\Forms\ContactForms;
use App\Support\Value;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Contato: o visitante escolhe a categoria (Residencial, Reforma…) e responde o
 * formulário dela; depois do envio, a tela de sucesso. "?tipo=slug" já abre com a
 * categoria escolhida (para as chamadas do site).
 */
class ContactController extends Controller
{
    public const string SUBMITTED_SESSION_KEY = 'contact.submitted_name';

    public function __invoke(Request $request, ContactForms $contactForms): View
    {
        $sections = Page::sectionsFor(SitePage::Contact);
        $submittedName = $request->session()->get(self::SUBMITTED_SESSION_KEY);
        $choices = $contactForms->choices();
        $selected = $contactForms->resolve(Value::nullableString($request->old('category', $request->query('tipo'))));

        return view('pages.contact', [
            'intro' => $sections['intro'],
            'success' => $sections['success'],
            // Nome de quem acabou de enviar (o envio grava na sessão e redireciona para cá).
            'submittedName' => is_string($submittedName) ? Value::nullableString(trim($submittedName)) : null,
            'wasSubmitted' => $submittedName !== null,
            'choices' => $choices,
            'forms' => $contactForms->forms(),
            'selected' => $choices === [] ? null : $selected,
            // Categoria → formulário, para o Alpine trocar o formulário sem recarregar.
            'formByChoice' => collect($choices)->mapWithKeys(fn (ContactChoice $choice): array => [$choice->slug => $choice->form->id])->all(),
        ]);
    }
}
