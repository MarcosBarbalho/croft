<?php

namespace App\Support\Embeds;

use App\Enums\EmbedProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Miniaturas dos embeds, baixadas uma única vez (ao inserir o bloco no painel) e
 * servidas pelo próprio site: a prévia não faz nenhuma requisição a terceiros.
 */
class EmbedThumbnails
{
    private const string DISK = 'public';

    public function url(EmbedUrl $embed): ?string
    {
        $path = $this->path($embed);

        return Storage::disk(self::DISK)->exists($path) ? Storage::disk(self::DISK)->url($path) : null;
    }

    /**
     * Baixa a miniatura se ainda não existir. Falhas são ignoradas: sem miniatura,
     * a prévia mostra só o nome da plataforma.
     */
    public function fetch(EmbedUrl $embed): void
    {
        if (Storage::disk(self::DISK)->exists($this->path($embed))) {
            return;
        }

        try {
            $remoteUrl = $this->remoteUrl($embed);

            if ($remoteUrl === null) {
                return;
            }

            $response = Http::timeout(5)->get($remoteUrl);

            if ($response->successful() && str_starts_with((string) $response->header('Content-Type'), 'image/')) {
                Storage::disk(self::DISK)->put($this->path($embed), $response->body());
            }
        } catch (ConnectionException) {
            // Sem rede ou plataforma fora do ar: segue sem miniatura.
        }
    }

    private function path(EmbedUrl $embed): string
    {
        return "embeds/{$embed->key()}.jpg";
    }

    private function remoteUrl(EmbedUrl $embed): ?string
    {
        return match ($embed->provider) {
            EmbedProvider::YouTube => "https://i.ytimg.com/vi/{$embed->id}/hqdefault.jpg",
            EmbedProvider::Vimeo => $this->vimeoThumbnailUrl($embed->id),
            // O Instagram exige app aprovado na Meta para expor miniaturas.
            EmbedProvider::Instagram => null,
        };
    }

    private function vimeoThumbnailUrl(string $id): ?string
    {
        $response = Http::timeout(5)->get('https://vimeo.com/api/oembed.json', [
            'url' => "https://vimeo.com/{$id}",
            'width' => 1280,
        ]);

        $url = $response->successful() ? $response->json('thumbnail_url') : null;

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }
}
