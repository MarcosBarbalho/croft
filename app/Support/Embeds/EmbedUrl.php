<?php

namespace App\Support\Embeds;

use App\Enums\EmbedProvider;

/**
 * Link de vídeo ou post reduzido a plataforma + ID. Todo o markup do embed é gerado
 * a partir desses dois valores, nunca a partir do link colado.
 */
final readonly class EmbedUrl
{
    private const string YOUTUBE_ID = '[A-Za-z0-9_-]{11}';

    public function __construct(
        public EmbedProvider $provider,
        public string $id,
        public bool $isVertical = false,
    ) {}

    public static function parse(?string $url): ?self
    {
        $parts = parse_url(trim((string) $url));

        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) preg_replace('/^(www\.|m\.)/', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '/';
        parse_str($parts['query'] ?? '', $query);

        return match ($host) {
            'youtube.com', 'youtube-nocookie.com' => self::fromYouTubePath($path, $query),
            'youtu.be' => self::matchYouTube('#^/('.self::YOUTUBE_ID.')/?$#', $path),
            'vimeo.com', 'player.vimeo.com' => preg_match('#^/(?:video/|channels/[\w-]+/)?(\d+)/?$#', $path, $m)
                ? new self(EmbedProvider::Vimeo, $m[1])
                : null,
            'instagram.com' => preg_match('#^/(?:[\w.]+/)?(p|reels?|tv)/([A-Za-z0-9_-]+)/?$#', $path, $m)
                ? new self(EmbedProvider::Instagram, ($m[1] === 'p' ? 'p' : 'reel').'/'.$m[2], isVertical: true)
                : null,
            default => null,
        };
    }

    /**
     * Nome de arquivo seguro para a miniatura (o ID do Instagram tem barra).
     */
    public function key(): string
    {
        return $this->provider->value.'-'.str_replace('/', '-', $this->id);
    }

    public function pageUrl(): string
    {
        return $this->provider->pageUrl($this->id);
    }

    public function iframeSrc(): string
    {
        return $this->provider->iframeSrc($this->id);
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    private static function fromYouTubePath(string $path, array $query): ?self
    {
        if ($path === '/watch') {
            $id = is_string($query['v'] ?? null) ? $query['v'] : '';

            return preg_match('#^'.self::YOUTUBE_ID.'$#', $id) ? new self(EmbedProvider::YouTube, $id) : null;
        }

        if (preg_match('#^/shorts/('.self::YOUTUBE_ID.')/?$#', $path, $m)) {
            return new self(EmbedProvider::YouTube, $m[1], isVertical: true);
        }

        return self::matchYouTube('#^/(?:embed|live)/('.self::YOUTUBE_ID.')/?$#', $path);
    }

    private static function matchYouTube(string $pattern, string $path): ?self
    {
        return preg_match($pattern, $path, $m) ? new self(EmbedProvider::YouTube, $m[1]) : null;
    }
}
