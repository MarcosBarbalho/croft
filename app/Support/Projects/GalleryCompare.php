<?php

namespace App\Support\Projects;

use App\Support\Images\ResponsiveImage;

/**
 * Antes e depois: duas fotos sobrepostas com uma alça para comparar.
 */
final readonly class GalleryCompare
{
    public function __construct(
        public ResponsiveImage $before,
        public ResponsiveImage $after,
        public string $beforeLabel,
        public string $afterLabel,
        public string $caption,
    ) {}
}
