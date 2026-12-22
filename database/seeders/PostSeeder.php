<?php

namespace Database\Seeders;

use App\Enums\PublicationStatus;
use App\Models\Post;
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
        /** @var list<array{title: string, excerpt: string, meta_description: string, cover: string|list<string>, tags: list<string>, days_ago: int|null, content: string}> $posts */
        $posts = require database_path('seeders/content/posts.php');

        foreach ($posts as $data) {
            $daysAgo = $data['days_ago'];

            $post = Post::create([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'excerpt' => $data['excerpt'],
                'meta_description' => $data['meta_description'],
                'content' => $this->withImages($data['content'], $images),
                'status' => $daysAgo === null ? PublicationStatus::Draft : PublicationStatus::Published,
                'published_at' => $daysAgo === null ? null : now()->subDays($daysAgo)->setTime(9, 30),
            ]);

            $post->tags()->sync(array_map(fn (string $name): int => Tag::firstOrCreate(['name' => $name])->id, $data['tags']));
            $images->attachCover($post, is_array($data['cover']) ? $images->one($data['cover']) : $data['cover']);
        }
    }

    /**
     * Troca [[imagem:arquivo|alt|legenda]] e [[foto:tipo,tipo]] (sorteada) pelo
     * bloco de imagem do editor.
     */
    private function withImages(string $content, SeedImages $images): string
    {
        $html = preg_replace_callback(
            '/\[\[imagem:([a-z0-9-]+)\|([^|\]]+)\|([^\]]*)\]\]/u',
            fn (array $match): string => $images->contentBlock($match[1], $match[2], $match[3] ?: null),
            $content,
        );

        $html = preg_replace_callback(
            '/\[\[foto:([a-z,]+)\]\]/',
            fn (array $match): string => $images->contentBlock($images->one(explode(',', $match[1]))),
            (string) $html,
        );

        // O editor salva sem quebras de linha entre os blocos.
        return str_replace("\n", '', (string) $html);
    }
}
