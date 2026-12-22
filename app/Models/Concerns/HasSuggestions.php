<?php

namespace App\Models\Concerns;

/**
 * Sugestões de posts e projetos afins (não ligados diretamente), escolhidas no
 * painel e guardadas como listas de ids (ver App\Support\Suggestions).
 *
 * @property list<int>|null $suggested_post_ids
 * @property list<int>|null $suggested_project_ids
 */
trait HasSuggestions
{
    public function initializeHasSuggestions(): void
    {
        $this->mergeFillable(['suggested_post_ids', 'suggested_project_ids']);
        $this->mergeCasts(['suggested_post_ids' => 'array', 'suggested_project_ids' => 'array']);
    }
}
