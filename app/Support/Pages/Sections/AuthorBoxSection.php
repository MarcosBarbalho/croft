<?php

namespace App\Support\Pages\Sections;

use App\Settings\ArchitectSettings;
use App\Settings\ContactSettings;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Caixa do autor no fim de cada post. Nome, foto e registro vêm do bloco global
 * Arquiteto (Site → Arquiteto).
 */
class AuthorBoxSection extends SectionType
{
    public function view(): string
    {
        return 'sections.author-box';
    }

    public function fields(): array
    {
        return [
            TextInput::make('label')->label(__('pages.fields.eyebrow'))->maxLength(40),
            Toggle::make('show_social_links')
                ->label(__('pages.fields.show_social_links'))
                ->helperText(__('pages.fields.show_social_links_help')),
        ];
    }

    public function emptyContent(): array
    {
        return ['label' => null, 'show_social_links' => true];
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
