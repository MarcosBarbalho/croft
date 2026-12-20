<?php

namespace App\Support\Projects;

use App\Support\Embeds\EmbedUrl;

final readonly class GalleryVideo
{
    public function __construct(
        public EmbedUrl $embed,
        public ?string $thumbnailUrl,
        public string $title,
        public string $text,
        public string $caption,
    ) {}
}
