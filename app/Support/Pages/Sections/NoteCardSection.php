<?php

namespace App\Support\Pages\Sections;

use App\Settings\ContactSettings;
use App\Support\Value;
use Filament\Forms\Components\TextInput;

/**
 * Card em destaque que leva ao email de contato (ex.: "Dúvidas sobre os seus dados?").
 */
class NoteCardSection extends SectionType
{
    public function view(): string
    {
        return 'sections.note-card';
    }

    public function fields(): array
    {
        return [
            TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(80),
            TextInput::make('text')
                ->label(__('pages.fields.text'))
                ->helperText(__('pages.fields.placeholders_help'))
                ->maxLength(160),
        ];
    }

    public function emptyContent(): array
    {
        return ['title' => null, 'text' => null];
    }

    public function viewData(array $content): array
    {
        $email = app(ContactSettings::class)->email;

        return [
            'title' => $content['title'] ?? null,
            // Texto simples: os dados entram sem HTML (a view escapa).
            'text' => strtr(Value::string($content['text'] ?? null), ['{email}' => $email ?? '']),
            'href' => $email ? 'mailto:'.$email : route('contact'),
        ];
    }
}
