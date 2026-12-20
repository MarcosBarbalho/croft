<?php

namespace App\Support\Pages\Sections;

use App\Settings\LayoutSettings;
use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Resumo do escritório com link para a página Sobre. Some quando ela está desligada.
 */
class AboutTeaserSection extends SectionType
{
    public function view(): string
    {
        return 'sections.about-teaser';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(120),
            Textarea::make('text')->label(__('pages.fields.text'))->rows(4)->maxLength(600),
            TextInput::make('link_label')->label(__('pages.fields.link_label'))->required()->maxLength(40),
            ImageField::make('image', __('pages.fields.photo'), '1600 × 1200 px'),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'text' => null, 'link_label' => null, 'image' => ImageField::empty()];
    }

    public function isAvailable(): bool
    {
        return app(LayoutSettings::class)->about_enabled;
    }

    public function viewData(array $content): array
    {
        return [...$content, 'image' => SectionImage::resolve($content['image'] ?? null)];
    }
}
