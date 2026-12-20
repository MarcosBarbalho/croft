<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Categorias do portfólio (fixas no código; o cliente só escolhe).
 */
enum ProjectCategory: string implements HasLabel
{
    case Residential = 'residential';
    case Commercial = 'commercial';
    case Interiors = 'interiors';

    public function getLabel(): string
    {
        return __("projects.categories.{$this->value}");
    }
}
