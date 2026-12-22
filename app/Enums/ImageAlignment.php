<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Posição de uma imagem no meio do texto: larga (um pouco além da coluna), na largura
 * da coluna, ou ao lado do parágrafo seguinte, que a contorna.
 */
enum ImageAlignment: string implements HasLabel
{
    case Wide = 'wide';
    case Column = 'column';
    case Left = 'left';
    case Right = 'right';

    public function getLabel(): string
    {
        return __("rich-content.image.alignments.{$this->value}");
    }
}
