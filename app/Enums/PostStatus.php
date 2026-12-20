<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Status editorial do post.
 *
 * Não existe status "agendado": um post Published com published_at no futuro
 * fica oculto até a data chegar (ver Post::published()).
 */
enum PostStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Published = 'published';

    public function getLabel(): string
    {
        return __("posts.statuses.{$this->value}");
    }
}
