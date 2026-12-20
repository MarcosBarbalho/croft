<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Support\Images\ContentImage;
use App\Support\Value;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Imagem no meio do texto, com texto alternativo obrigatório e legenda opcional.
 */
class ImageBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'image';
    }

    public static function getLabel(): string
    {
        return __('rich-content.image.label');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::Photo;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription(__('rich-content.image.description'))
            ->schema([
                FileUpload::make('image')
                    ->label(__('rich-content.image.file'))
                    ->image()
                    ->maxSize(12288)
                    ->disk(ContentImage::DISK)
                    ->directory(ContentImage::DIRECTORY)
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(ContentImage::class)->store($file))
                    ->required(),
                TextInput::make('alt')
                    ->label(__('rich-content.image.alt'))
                    ->helperText(__('rich-content.image.alt_help'))
                    ->maxLength(255)
                    ->required(),
                TextInput::make('caption')
                    ->label(__('rich-content.caption'))
                    ->maxLength(255),
            ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        return static::getLabel();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return static::toHtml($config, []);
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        $url = ContentImage::url(self::firstFile($config['image'] ?? null));

        if ($url === null) {
            return '';
        }

        return view('rich-content.image', [
            'url' => $url,
            'alt' => Value::string($config['alt'] ?? null),
            'caption' => Value::string($config['caption'] ?? null),
        ])->render();
    }

    /**
     * O FileUpload guarda o caminho como string ou como lista de um item.
     */
    private static function firstFile(mixed $value): mixed
    {
        return is_array($value) ? (array_values($value)[0] ?? null) : $value;
    }
}
