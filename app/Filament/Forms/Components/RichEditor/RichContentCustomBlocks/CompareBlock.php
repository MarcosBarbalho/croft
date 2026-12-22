<?php

namespace App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks;

use App\Filament\Forms\Components\GalleryBuilder;
use App\Support\Projects\ProjectGallery;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Support\Icons\Heroicon;

/**
 * Antes e depois no meio do post (o mesmo item da galeria, como bloco próprio).
 */
class CompareBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'compare';
    }

    public static function getLabel(): string
    {
        return __('projects.gallery.compare');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::ArrowsRightLeft;
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalDescription(__('rich-content.compare.description'))
            ->modalWidth('3xl')
            ->schema(GalleryBuilder::compareFields());
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function getPreviewLabel(array $config): string
    {
        return static::getLabel();
    }

    /**
     * Prévia do editor (sem o CSS do site): só o rótulo do bloco.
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
        $compare = ProjectGallery::compare($config);

        return $compare === null ? '' : view('rich-content.compare', ['compare' => $compare])->render();
    }
}
