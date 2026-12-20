<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

/**
 * Redes com ícone pronto (Simple Icons, licença CC0, em resources/svg/social).
 * "Outro" usa um globo, ou o ícone SVG enviado pelo cliente.
 */
enum SocialNetwork: string implements HasLabel
{
    case Instagram = 'instagram';
    case LinkedIn = 'linkedin';
    case Pinterest = 'pinterest';
    case YouTube = 'youtube';
    case Facebook = 'facebook';
    case TikTok = 'tiktok';
    case Behance = 'behance';
    case Vimeo = 'vimeo';
    case Threads = 'threads';
    case X = 'x';
    case Houzz = 'houzz';
    case Medium = 'medium';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::LinkedIn => 'LinkedIn',
            self::YouTube => 'YouTube',
            self::TikTok => 'TikTok',
            self::X => 'X (Twitter)',
            self::Other => __('settings.social.other'),
            default => Str::headline($this->name),
        };
    }

    /**
     * SVG inline do ícone, colorido pela cor do tema (fill via CSS). Os arquivos são
     * do repositório, nunca do cliente.
     */
    public function svg(): string
    {
        /** @var array<string, string> $cache */
        static $cache = [];

        $file = $this === self::Other ? 'globe' : $this->value;

        return $cache[$file] ??= (string) preg_replace(
            ['#<title>.*?</title>#', '#^<svg #'],
            ['', '<svg aria-hidden="true" focusable="false" '],
            trim((string) file_get_contents(resource_path("svg/social/{$file}.svg"))),
        );
    }
}
