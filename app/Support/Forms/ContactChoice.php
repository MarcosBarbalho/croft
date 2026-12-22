<?php

namespace App\Support\Forms;

use App\Models\ContactCategory;
use App\Models\Form;

/**
 * Uma opção do Contato: a categoria (ou "Outro") e o formulário que ela mostra.
 * Sem categorias no site, há uma única opção sem nome, com o formulário padrão.
 */
final readonly class ContactChoice
{
    public function __construct(
        public string $slug,
        public ?string $name,
        public Form $form,
        public ?ContactCategory $category = null,
    ) {}
}
