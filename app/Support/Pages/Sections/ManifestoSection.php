<?php

namespace App\Support\Pages\Sections;

use Filament\Forms\Components\Textarea;

/**
 * Frase de manifesto em destaque (com um complemento em tom suave) e duas colunas de texto.
 */
class ManifestoSection extends SectionType
{
    public function view(): string
    {
        return 'sections.manifesto';
    }

    public function fields(): array
    {
        return [
            Textarea::make('statement')->label(__('pages.fields.statement'))->required()->rows(2)->maxLength(240),
            Textarea::make('statement_muted')
                ->label(__('pages.fields.statement_muted'))
                ->helperText(__('pages.fields.statement_muted_help'))
                ->rows(2)
                ->maxLength(200),
            Textarea::make('column_left')->label(__('pages.fields.column_left'))->rows(4)->maxLength(600),
            Textarea::make('column_right')->label(__('pages.fields.column_right'))->rows(4)->maxLength(600),
        ];
    }

    public function emptyContent(): array
    {
        return ['statement' => null, 'statement_muted' => null, 'column_left' => null, 'column_right' => null];
    }
}
