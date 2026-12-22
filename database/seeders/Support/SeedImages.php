<?php

namespace Database\Seeders\Support;

use App\Enums\FocalPoint;
use App\Enums\ImageAlignment;
use App\Models\Post;
use App\Support\Images\ContentImage;
use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use App\Support\Projects\ProjectGallery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;

/**
 * Fotos dos dados de exemplo (database/seeders/images), descritas no catálogo
 * database/seeders/content/images.php. Passam pelo mesmo processamento dos uploads
 * do painel (WebP em vários tamanhos). O sorteio por tipo prefere as fotos menos
 * usadas, para variar entre os espaços; uma instância por seed (registrada no
 * DatabaseSeeder), para a contagem valer entre os seeders.
 */
final class SeedImages
{
    /** @var array<string, array{alt: string, caption: string|null, kinds: list<string>, focus?: string}> */
    private array $catalog;

    /** @var array<string, int> */
    private array $uses = [];

    public function __construct()
    {
        /** @var array<string, array{alt: string, caption: string|null, kinds: list<string>, focus?: string}> $catalog */
        $catalog = require database_path('seeders/content/images.php');
        $this->catalog = array_filter($catalog, fn (string $name): bool => is_file(self::file($name)), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Fotos sorteadas entre os tipos pedidos, sem repetir na mesma chamada.
     *
     * @param  list<string>  $kinds
     * @param  list<string>  $except
     * @return list<string>
     */
    public function random(array $kinds, int $count = 1, array $except = []): array
    {
        /** @var list<string> $candidates */
        $candidates = Arr::shuffle(array_keys(array_filter(
            $this->catalog,
            fn (array $photo, string $name): bool => array_intersect($kinds, $photo['kinds']) !== [] && ! in_array($name, $except, true),
            ARRAY_FILTER_USE_BOTH,
        )));
        // Ordenação estável: entre as igualmente usadas, vale a ordem sorteada.
        usort($candidates, fn (string $a, string $b): int => ($this->uses[$a] ?? 0) <=> ($this->uses[$b] ?? 0));
        $names = array_slice($candidates, 0, $count);

        foreach ($names as $name) {
            $this->uses[$name] = ($this->uses[$name] ?? 0) + 1;
        }

        return $names;
    }

    /**
     * Uma foto sorteada entre os tipos pedidos (null se não houver nenhuma).
     *
     * @param  list<string>  $kinds
     */
    public function one(array $kinds): ?string
    {
        return $this->random($kinds)[0] ?? null;
    }

    /**
     * Valor de um espaço de foto (páginas, projetos, arquiteto). Texto alternativo e
     * ponto focal vêm do catálogo quando não informados.
     *
     * @return array<string, mixed>
     */
    public function section(?string $name, ?string $alt = null, ?FocalPoint $focus = null): array
    {
        if ($name === null || ! isset($this->catalog[$name])) {
            return ImageField::empty();
        }

        return [
            'path' => app(SectionImage::class)->store($this->upload($name)),
            'alt' => $alt ?? $this->catalog[$name]['alt'],
            'focus' => ($focus ?? FocalPoint::tryFrom($this->catalog[$name]['focus'] ?? '') ?? FocalPoint::Center)->value,
        ];
    }

    /**
     * Espaço de foto com uma foto sorteada entre os tipos pedidos.
     *
     * @param  list<string>  $kinds
     * @return array<string, mixed>
     */
    public function randomSection(array $kinds): array
    {
        return $this->section($this->one($kinds));
    }

    /**
     * Itens de galeria (fotos) sorteados entre os tipos pedidos, com a legenda do catálogo.
     *
     * @param  list<string>  $kinds
     * @param  list<string>  $except
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function galleryPhotos(array $kinds, int $count, array $except = []): array
    {
        return array_map(fn (string $name): array => [
            'type' => ProjectGallery::PHOTO,
            'data' => ['image' => $this->section($name), 'caption' => $this->caption($name)],
        ], $this->random($kinds, $count, $except));
    }

    /**
     * Item de antes e depois com duas fotos do catálogo.
     *
     * @return array{type: string, data: array<string, mixed>}
     */
    public function compare(string $before, string $after, ?string $caption = null): array
    {
        return [
            'type' => ProjectGallery::COMPARE,
            'data' => ['before' => $this->section($before), 'after' => $this->section($after), 'caption' => $caption],
        ];
    }

    public function caption(string $name): ?string
    {
        return $this->catalog[$name]['caption'] ?? null;
    }

    /**
     * Bloco de imagem no meio do texto de um post (como o editor salva).
     */
    public function contentBlock(?string $name, ?string $alt = null, ?string $caption = null, ImageAlignment $align = ImageAlignment::Wide): string
    {
        if ($name === null || ! isset($this->catalog[$name])) {
            return '';
        }

        $config = [
            'image' => app(ContentImage::class)->store($this->upload($name)),
            'alt' => $alt ?? $this->catalog[$name]['alt'],
            'caption' => $caption ?? $this->caption($name),
            'align' => $align->value,
        ];

        return sprintf('<div data-type="customBlock" data-config="%s" data-id="image"></div>', e((string) json_encode($config)));
    }

    public function attachCover(Post $post, ?string $name): void
    {
        if ($name !== null && isset($this->catalog[$name])) {
            $post->addMedia(self::file($name))->preservingOriginal()->toMediaCollection(Post::COVER);
        }
    }

    private function upload(string $name): UploadedFile
    {
        return new UploadedFile(self::file($name), "{$name}.jpg", 'image/jpeg', null, true);
    }

    private static function file(string $name): string
    {
        return database_path("seeders/images/{$name}.jpg");
    }
}
