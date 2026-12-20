<?php

namespace App\Support\Pages\Sections;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Cabeçalho das listagens (Projetos, Blog): título grande à esquerda, introdução
 * e contagem à direita. A contagem vem do controller.
 */
class ListingHeaderSection extends SectionType
{
    public function view(): string
    {
        return 'sections.listing-header';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.page_title'))->required()->maxLength(40),
            Textarea::make('intro')->label(__('pages.fields.intro'))->rows(3)->maxLength(300),
            Toggle::make('show_count')->label(__('pages.fields.show_count'))->helperText(__('pages.fields.show_count_help')),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'intro' => null, 'show_count' => true];
    }
}
