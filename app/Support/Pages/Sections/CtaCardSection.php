<?php

namespace App\Support\Pages\Sections;

use App\Enums\CtaCardVariant;
use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Card de chamada entre seções; o card inteiro leva à página de contato.
 * O formato (largura, posição, com ou sem foto) é fixo no código.
 */
class CtaCardSection extends SectionType
{
    public function __construct(public readonly CtaCardVariant $variant) {}

    public function view(): string
    {
        return 'sections.cta-card';
    }

    public function fields(): array
    {
        $fields = [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(120),
            Textarea::make('text')->label(__('pages.fields.text'))->rows(2)->maxLength(240),
        ];

        if ($this->variant->hasImage()) {
            $fields[] = ImageField::make('image', __('pages.fields.background_image'), '2400 × 1200 px');
        }

        return $fields;
    }

    public function emptyContent(): array
    {
        $content = ['eyebrow' => null, 'title' => null, 'text' => null];

        if ($this->variant->hasImage()) {
            $content['image'] = ImageField::empty();
        }

        return $content;
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'variant' => $this->variant->value,
            'image' => $this->variant->hasImage() ? SectionImage::resolve($content['image'] ?? null) : null,
        ];
    }
}
