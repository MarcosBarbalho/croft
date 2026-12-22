<?php

namespace Database\Seeders;

use App\Enums\ImageAlignment;
use App\Enums\PublicationStatus;
use App\Models\Post;
use App\Models\Project;
use App\Models\Tag;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Blog de exemplo (textos em database/seeders/content/posts.php): publicados,
 * um rascunho e um agendado. Capas genéricas e parte das fotos do texto são sorteadas.
 */
class PostSeeder extends Seeder
{
    public function run(SeedImages $images): void
    {
        /** @var list<array{title: string, excerpt: string, meta_description: string, cover: string|list<string>, tags: list<string>, project?: string, days_ago: int|null, content: string}> $posts */
        $posts = require database_path('seeders/content/posts.php');

        foreach ($posts as $data) {
            $daysAgo = $data['days_ago'];

            $post = Post::create([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'excerpt' => $data['excerpt'],
                'meta_description' => $data['meta_description'],
                'content' => $this->withBlocks($data['content'], $images),
                'project_id' => isset($data['project']) ? Project::query()->where('title', $data['project'])->value('id') : null,
                'status' => $daysAgo === null ? PublicationStatus::Draft : PublicationStatus::Published,
                'published_at' => $daysAgo === null ? null : now()->subDays($daysAgo)->setTime(9, 30),
            ]);

            $post->tags()->sync(array_map(fn (string $name): int => Tag::firstOrCreate(['name' => $name])->id, $data['tags']));
            $images->attachCover($post, is_array($data['cover']) ? $images->one($data['cover']) : $data['cover']);
        }
    }

    /**
     * Troca os marcadores do conteúdo pelos blocos do editor: [[imagem:arquivo|alt|legenda|posição]],
     * [[foto:tipo,tipo|posição]] (foto sorteada) e [[citacao:texto|autor]].
     */
    private function withBlocks(string $content, SeedImages $images): string
    {
        $align = fn (string $value): ImageAlignment => ImageAlignment::tryFrom($value) ?? ImageAlignment::Wide;

        $html = preg_replace_callback(
            '/\[\[imagem:([a-z0-9-]+)\|([^|\]]+)\|([^|\]]*)(?:\|([a-z]+))?\]\]/u',
            fn (array $match): string => $images->contentBlock($match[1], $match[2], $match[3] ?: null, $align($match[4] ?? '')),
            $content,
        );

        $html = preg_replace_callback(
            '/\[\[foto:([a-z,]+)(?:\|([a-z]+))?\]\]/',
            fn (array $match): string => $images->contentBlock($images->one(explode(',', $match[1])), align: $align($match[2] ?? '')),
            (string) $html,
        );

        $html = preg_replace_callback(
            '/\[\[citacao:([^|\]]+)(?:\|([^\]]*))?\]\]/u',
            fn (array $match): string => $this->block('quote', ['quote' => $match[1], 'author' => $match[2] ?? '']),
            (string) $html,
        );

        $html = preg_replace_callback(
            '/\[\[galeria:([a-z,]+)\|(\d+)\]\]/',
            fn (array $match): string => $this->block('gallery', ['items' => $images->galleryPhotos(explode(',', $match[1]), (int) $match[2])]),
            (string) $html,
        );

        $html = preg_replace_callback(
            '/\[\[antes-depois:([a-z0-9-]+)\|([a-z0-9-]+)\|([^\]]*)\]\]/u',
            fn (array $match): string => $this->block('compare', $images->compare($match[1], $match[2], $match[3])['data']),
            (string) $html,
        );

        $html = preg_replace_callback(
            '/\[\[projeto:([^\]]+)\]\]/u',
            fn (array $match): string => $this->block('project', ['project_id' => Project::query()->where('title', $match[1])->value('id')]),
            (string) $html,
        );

        // O editor salva sem quebras de linha entre os blocos.
        return str_replace("\n", '', (string) $html);
    }

    /**
     * Bloco do editor como o Filament o salva.
     *
     * @param  array<string, mixed>  $config
     */
    private function block(string $id, array $config): string
    {
        return sprintf('<div data-type="customBlock" data-config="%s" data-id="%s"></div>', e((string) json_encode($config)), $id);
    }
}
