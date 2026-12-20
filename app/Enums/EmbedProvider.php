<?php

namespace App\Enums;

/**
 * Plataformas aceitas no bloco de vídeo/post incorporado. Qualquer outro link é recusado.
 */
enum EmbedProvider: string
{
    case YouTube = 'youtube';
    case Vimeo = 'vimeo';
    case Instagram = 'instagram';

    public function label(): string
    {
        return match ($this) {
            self::YouTube => 'YouTube',
            self::Vimeo => 'Vimeo',
            self::Instagram => 'Instagram',
        };
    }

    /**
     * Link para abrir na plataforma (usado quando o JavaScript está desligado).
     */
    public function pageUrl(string $id): string
    {
        return match ($this) {
            self::YouTube => "https://www.youtube.com/watch?v={$id}",
            self::Vimeo => "https://vimeo.com/{$id}",
            self::Instagram => "https://www.instagram.com/{$id}/",
        };
    }

    /**
     * Endereço do player. Só é carregado quando o visitante clica na prévia.
     */
    public function iframeSrc(string $id): string
    {
        return match ($this) {
            self::YouTube => "https://www.youtube-nocookie.com/embed/{$id}?autoplay=1&rel=0",
            self::Vimeo => "https://player.vimeo.com/video/{$id}?autoplay=1&dnt=1",
            self::Instagram => "https://www.instagram.com/{$id}/embed/",
        };
    }
}
