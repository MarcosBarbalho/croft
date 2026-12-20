<?php

namespace App\Support\Pages\Sections;

use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use Filament\Forms\Components\TextInput;

/**
 * Três fotos em alturas diferentes, alinhadas pela base (ex.: "Bastidores").
 */
class PhotoTrioSection extends SectionType
{
    private const array SLOTS = ['photo_1' => '1600 × 1500 px', 'photo_2' => '1200 × 1000 px', 'photo_3' => '1000 × 1300 px'];

    public function view(): string
    {
        return 'sections.photo-trio';
    }

    public function fields(): array
    {
        $fields = [TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(60)];

        foreach (self::SLOTS as $slot => $size) {
            $fields[] = ImageField::make($slot, __('pages.fields.'.$slot), $size);
        }

        return $fields;
    }

    public function emptyContent(): array
    {
        return ['title' => null, ...array_map(fn (): array => ImageField::empty(), self::SLOTS)];
    }

    public function viewData(array $content): array
    {
        return [
            'title' => $content['title'] ?? null,
            'photos' => array_map(fn (string $slot): mixed => SectionImage::resolve($content[$slot] ?? null), array_keys(self::SLOTS)),
        ];
    }
}
