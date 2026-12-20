<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Parte da foto que nunca deve ser cortada quando o espaço tem outra proporção.
 */
enum FocalPoint: string implements HasLabel
{
    case Center = 'center';
    case Top = 'top';
    case Bottom = 'bottom';
    case Left = 'left';
    case Right = 'right';
    case TopLeft = 'top-left';
    case TopRight = 'top-right';
    case BottomLeft = 'bottom-left';
    case BottomRight = 'bottom-right';

    public function getLabel(): string
    {
        return __("pages.focal_points.{$this->value}");
    }

    /**
     * Valor para o CSS object-position.
     */
    public function position(): string
    {
        return str_replace('-', ' ', $this->value);
    }
}
