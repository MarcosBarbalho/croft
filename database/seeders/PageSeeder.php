<?php

namespace Database\Seeders;

use App\Enums\SitePage;
use App\Models\Page;
use App\Models\Project;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;

/**
 * Fotos dos espaços fixos das páginas, sorteadas por tipo a cada seed. Os textos
 * ficam os padrões do código (lang/pt_BR/pages.php), que já falam do escritório.
 */
class PageSeeder extends Seeder
{
    /** Slides do carrossel da home (cada um ligado a um projeto). */
    private const int SLIDES = 4;

    public function run(SeedImages $images): void
    {
        $this->publish(SitePage::Home, [
            // Projetos sorteados, com a própria capa; título e categoria vêm do projeto.
            'hero' => ['slides' => Project::published()->whereNotNull('cover')->inRandomOrder()->take(self::SLIDES)->get()
                ->map(fn (Project $project): array => ['image' => $project->cover, 'project_id' => $project->id, 'eyebrow' => null, 'title' => null])
                ->all()],
            'projects_cta' => ['image' => $images->randomSection(['construction'])],
            'about' => ['image' => $images->randomSection(['team', 'model'])],
            'blog_cta' => ['image' => $images->randomSection(['drawing'])],
        ]);

        $this->publish(SitePage::About, [
            'hero' => ['image' => $images->randomSection(['model', 'drawing'])],
            'behind_the_scenes' => [
                'photo_1' => $images->randomSection(['team', 'construction']),
                'photo_2' => $images->randomSection(['drawing']),
                'photo_3' => $images->randomSection(['model', 'construction']),
            ],
        ]);

        $this->publish(SitePage::Contact, [
            'success' => [
                'projects_image' => $images->randomSection(['building']),
                'blog_image' => $images->randomSection(['drawing']),
            ],
        ]);

        $this->publish(SitePage::Projects, [
            'listing_cta' => ['image' => $images->randomSection(['construction', 'building'])],
        ]);

        $this->publish(SitePage::Blog, [
            'listing_cta' => ['image' => $images->randomSection(['drawing'])],
            'post_cta' => ['image' => $images->randomSection(['model', 'drawing'])],
        ]);
    }

    /**
     * Publica a página com os campos informados; o resto vem dos padrões.
     *
     * @param  array<string, array<string, mixed>>  $content
     */
    private function publish(SitePage $key, array $content): void
    {
        $page = Page::for($key);
        $page->published = $content;
        $page->published_at = now();
        $page->save();
    }
}
