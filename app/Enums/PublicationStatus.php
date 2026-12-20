<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Status editorial de conteúdos publicáveis (posts e projetos).
 *
 * Não existe status "agendado": um post Published com published_at no futuro
 * fica oculto até a data chegar (ver HasPublication::published()).
 */
enum PublicationStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Published = 'published';

    public function getLabel(): string
    {
        return __("publication.statuses.{$this->value}");
    }
}
