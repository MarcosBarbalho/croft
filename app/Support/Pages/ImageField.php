<?php

namespace App\Support\Pages;

use App\Enums\FocalPoint;
use App\Support\Images\SectionImage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Espaço de foto de uma seção: arquivo, texto alternativo (obrigatório quando há
 * foto) e ponto focal. Salvo como ['path' => ..., 'alt' => ..., 'focus' => ...].
 */
final class ImageField
{
    /**
     * @param  string  $size  dimensões recomendadas, ex.: "2400 × 1600 px"
     */
    public static function make(string $name, string $label, string $size, bool $required = false): Fieldset
    {
        return Fieldset::make($label)
            ->statePath($name)
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                FileUpload::make('path')
                    ->hiddenLabel()
                    ->helperText(__('pages.fields.image_help', ['size' => $size]))
                    ->image()
                    ->maxSize(12288)
                    ->disk(SectionImage::DISK)
                    ->directory(SectionImage::DIRECTORY)
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(SectionImage::class)->store($file))
                    ->required($required)
                    ->live()
                    ->columnSpanFull(),
                TextInput::make('alt')
                    ->label(__('pages.fields.alt'))
                    ->helperText(__('pages.fields.alt_help'))
                    ->maxLength(255)
                    ->required(fn (Get $get): bool => filled($get('path'))),
                Select::make('focus')
                    ->label(__('pages.fields.focus'))
                    ->helperText(__('pages.fields.focus_help'))
                    ->options(FocalPoint::class)
                    ->default(FocalPoint::Center->value)
                    ->selectablePlaceholder(false),
            ]);
    }

    /**
     * Valor vazio do espaço de foto.
     *
     * @return array{path: null, alt: null, focus: string}
     */
    public static function empty(): array
    {
        return ['path' => null, 'alt' => null, 'focus' => FocalPoint::Center->value];
    }
}
