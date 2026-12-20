<?php

namespace App\Support\Pages\Sections;

use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Topo do Sobre: título da página e texto à esquerda, foto encostada na borda direita.
 */
class AboutHeroSection extends SectionType
{
    public function view(): string
    {
        return 'sections.about-hero';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.page_title'))->required()->maxLength(80),
            Textarea::make('lead')->label(__('pages.fields.lead'))->rows(3)->maxLength(300),
            ImageField::make('image', __('pages.fields.photo'), '1600 × 1400 px'),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'lead' => null, 'image' => ImageField::empty()];
    }

    public function viewData(array $content): array
    {
        return [...$content, 'image' => SectionImage::resolve($content['image'] ?? null)];
    }
}
