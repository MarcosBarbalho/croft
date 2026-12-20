<?php

namespace App\Support\Images;

/**
 * Foto validada para o <img>: srcset em WebP, texto alternativo e ponto focal.
 */
final readonly class ResponsiveImage
{
    public function __construct(
        public string $src,
        public string $srcset,
        public string $alt,
        public string $position,
    ) {}
}
