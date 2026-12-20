<?php

namespace App\Support\Projects;

use App\Support\Images\ResponsiveImage;

final readonly class GalleryPhoto
{
    public function __construct(
        public ResponsiveImage $image,
        public string $caption,
    ) {}
}
