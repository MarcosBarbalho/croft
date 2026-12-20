<?php

namespace App\Support\Pages\Sections;

use App\Settings\ArchitectSettings;
use App\Settings\ContactSettings;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Apresentação do arquiteto responsável. Nome, registro e foto vêm do bloco global
 * (Site → Arquiteto); aqui ficam só os textos desta seção.
 */
class ArchitectSection extends SectionType
{
    public function view(): string
    {
        return 'sections.architect';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')
                ->label(__('pages.fields.eyebrow'))
                ->helperText(__('pages.fields.architect_help'))
                ->maxLength(40),
            Textarea::make('quote')->label(__('pages.fields.quote'))->rows(4)->maxLength(400),
            Toggle::make('show_social_links')
                ->label(__('pages.fields.show_social_links'))
                ->helperText(__('pages.fields.show_social_links_help')),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'quote' => null, 'show_social_links' => true];
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'architect' => app(ArchitectSettings::class),
            'socialLinks' => ($content['show_social_links'] ?? false) ? app(ContactSettings::class)->visibleSocialLinks() : [],
        ];
    }
}
