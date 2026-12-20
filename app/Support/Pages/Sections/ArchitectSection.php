<?php

namespace App\Support\Pages\Sections;

use App\Settings\ContactSettings;
use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Apresentação do arquiteto responsável: foto, nome, registro no CAU, citação e redes.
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
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('name')->label(__('pages.fields.name'))->required()->maxLength(80),
            TextInput::make('registration')
                ->label(__('pages.fields.registration'))
                ->helperText(__('pages.fields.registration_help'))
                ->maxLength(40),
            Textarea::make('quote')->label(__('pages.fields.quote'))->rows(4)->maxLength(400),
            ImageField::make('photo', __('pages.fields.photo'), '1600 × 2000 px'),
            Toggle::make('show_social_links')
                ->label(__('pages.fields.show_social_links'))
                ->helperText(__('pages.fields.show_social_links_help')),
        ];
    }

    public function emptyContent(): array
    {
        return [
            'eyebrow' => null,
            'name' => null,
            'registration' => null,
            'quote' => null,
            'photo' => ImageField::empty(),
            'show_social_links' => true,
        ];
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'photo' => SectionImage::resolve($content['photo'] ?? null),
            'socialLinks' => ($content['show_social_links'] ?? false) ? app(ContactSettings::class)->visibleSocialLinks() : [],
        ];
    }
}
