<?php

namespace App\Support\Forms;

use App\Enums\SitePage;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\Page;
use App\Settings\ContactSettings;
use App\Support\Value;

/**
 * Quais formulários a página Contato oferece: uma opção por categoria visível
 * (com o formulário dela ou o padrão) e "Outro" com o formulário padrão. Sem
 * categoria disponível, o formulário padrão aparece direto.
 */
final class ContactForms
{
    /** @var list<ContactChoice>|null */
    private ?array $choices = null;

    public function __construct(private readonly ContactSettings $settings) {}

    /**
     * Opções que o visitante escolhe antes do formulário (vazia quando não há escolha a fazer).
     *
     * @return list<ContactChoice>
     */
    public function choices(): array
    {
        if ($this->choices !== null) {
            return $this->choices;
        }

        $default = $this->defaultForm();
        $choices = [];

        foreach (ContactCategory::query()->visible()->with('form')->get() as $category) {
            $form = $category->form ?? $default;

            if ($form !== null) {
                $choices[] = new ContactChoice($category->slug, $category->name, $form, $category);
            }
        }

        if ($choices !== [] && $default !== null) {
            $choices[] = new ContactChoice(ContactCategory::OTHER_SLUG, $this->otherLabel(), $default);
        }

        return $this->choices = $choices;
    }

    /**
     * Opção correspondente ao que o visitante escolheu. Sem categorias, o formulário
     * padrão (opção sem nome); com categorias, null se a escolha não existe.
     */
    public function resolve(?string $slug): ?ContactChoice
    {
        $choices = $this->choices();

        if ($choices === []) {
            $default = $this->defaultForm();

            return $default === null ? null : new ContactChoice('', null, $default);
        }

        return collect($choices)->first(fn (ContactChoice $choice): bool => $choice->slug === $slug);
    }

    /**
     * Formulários distintos em uso, pelo id (um formulário pode servir a várias categorias).
     *
     * @return array<int, Form>
     */
    public function forms(): array
    {
        $choices = $this->choices() ?: array_filter([$this->resolve(null)]);
        $forms = [];

        foreach ($choices as $choice) {
            $forms[$choice->form->id] = $choice->form;
        }

        return $forms;
    }

    public function defaultForm(): ?Form
    {
        return $this->settings->form_id === null ? null : Form::query()->find($this->settings->form_id);
    }

    /**
     * Nome da opção "Outro", editável em Páginas → Contato.
     */
    private function otherLabel(): string
    {
        $intro = Page::sectionsFor(SitePage::Contact)['intro'] ?? null;

        return Value::nullableString($intro?->data['other_label'] ?? null) ?? __('pages.defaults.contact.intro.other_label');
    }
}
