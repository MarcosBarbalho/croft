<?php

namespace App\Support\Projects;

/**
 * Uma linha da galeria do projeto. O layout vem da posição (fixo no código):
 * "full" (1 foto larga), "pair" (2 fotos desencontradas), "offset" (1 foto à
 * direita), "video" (texto ao lado do vídeo) ou "compare" (antes e depois).
 */
final readonly class GalleryRow
{
    /**
     * @param  list<GalleryPhoto>  $photos
     */
    public function __construct(
        public string $layout,
        public array $photos = [],
        public ?GalleryVideo $video = null,
        public ?GalleryCompare $compare = null,
    ) {}
}
