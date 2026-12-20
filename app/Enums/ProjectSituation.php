<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Situação do projeto mostrada na ficha (opções fixas no código).
 */
enum ProjectSituation: string implements HasLabel
{
    case Concept = 'concept';
    case InDesign = 'in_design';
    case UnderConstruction = 'under_construction';
    case Completed = 'completed';

    public function getLabel(): string
    {
        return __("projects.situations.{$this->value}");
    }
}
