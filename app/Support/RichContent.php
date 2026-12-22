<?php

namespace App\Support;

use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\CompareBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\EmbedBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\GalleryBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ImageBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\ProjectBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\QuoteBlock;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\HtmlString;

/**
 * Configuração comum do texto rico (posts e, depois, projetos): os blocos aceitos
 * no editor e a renderização segura para o site.
 */
class RichContent
{
    /**
     * @return list<class-string<RichContentCustomBlock>>
     */
    public static function blocks(): array
    {
        return [ImageBlock::class, GalleryBlock::class, CompareBlock::class, EmbedBlock::class, QuoteBlock::class, ProjectBlock::class];
    }

    /**
     * Renderiza e sanitiza o HTML do editor. Os blocos são gerados pelo nosso código
     * a partir de valores validados, então o sanitizador os preserva.
     */
    public static function render(?string $content): HtmlString
    {
        return new HtmlString(
            RichContentRenderer::make($content ?? '')
                ->customBlocks(self::blocks())
                ->toHtml(),
        );
    }
}
