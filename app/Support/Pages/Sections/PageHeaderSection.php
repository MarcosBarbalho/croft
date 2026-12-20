<?php

namespace App\Support\Pages\Sections;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Cabeçalho simples de página: texto pequeno, título (h1) e introdução.
 */
class PageHeaderSection extends SectionType
{
    public function view(): string
    {
        return 'sections.page-header';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.page_title'))->required()->maxLength(80),
            Textarea::make('lead')->label(__('pages.fields.lead'))->rows(2)->maxLength(300),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'lead' => null];
    }
}
