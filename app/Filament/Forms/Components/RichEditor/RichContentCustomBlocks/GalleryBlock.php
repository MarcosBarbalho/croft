<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Filament\Forms\Components\GalleryBuilder;
use App\Support\Projects\ProjectGallery;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Support\Icons\Heroicon;

/**
 * Galeria no meio do post: fotos, vídeos e antes e depois, nas mesmas linhas
 * orgânicas da galeria dos projetos. Fotos sempre inteiras, no formato original.
 */
class GalleryBlock extends RichContentCustomBlock
{
    /** Máximo de itens numa galeria de post. */
    public const int MAX_ITEMS = 8;

    public static function getId(): string
    {
        return 'gallery';
    }

    public static function getLabel(): string
    {
        return __('rich-content.gallery.label');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::RectangleGroup;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription(__('rich-content.gallery.description'))
            ->modalWidth('3xl')
            ->schema([
                GalleryBuilder::make('items', self::MAX_ITEMS)->minItems(1)->required(),
            ])
            ->mutateDataUsing(function (array $data): array {
                ProjectGallery::fetchThumbnails($data['items'] ?? []);

                return $data;
            });
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        $count = is_array($config['items'] ?? null) ? count($config['items']) : 0;

        return trans_choice('rich-content.gallery.preview', $count);
    }

    /**
     * Prévia do editor (sem o CSS do site): só a contagem, no rótulo do bloco.
     *
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        return '';
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        $rows = ProjectGallery::rows(is_array($config['items'] ?? null) ? $config['items'] : []);

        return $rows === [] ? '' : view('rich-content.gallery', ['rows' => $rows])->render();
    }
}
