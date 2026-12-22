<?php

namespace Database\Seeders;

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Enums\PublicationStatus;
use App\Models\Project;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Portfólio de exemplo (textos em database/seeders/content/projects.php): capa fixa,
 * galeria sorteada.
 */
class ProjectSeeder extends Seeder
{
    public function run(SeedImages $images): void
    {
        /** @var list<array{title: string, summary: string, description: string, location: string, year: int, area: int, category: string, situation: string, status: string, days_ago: int|null, cover: string, gallery: array{kinds: list<string>, count: int}, compare?: array{0: string, 1: string, 2: string}}> $projects */
        $projects = require database_path('seeders/content/projects.php');

        foreach ($projects as $data) {
            $published = $data['status'] === 'published';

            Project::create([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']),
                'summary' => $data['summary'],
                'description' => $data['description'],
                'location' => $data['location'],
                'year' => $data['year'],
                'area' => $data['area'],
                'category' => ProjectCategory::from($data['category']),
                'situation' => ProjectSituation::from($data['situation']),
                'status' => $published ? PublicationStatus::Published : PublicationStatus::Draft,
                'published_at' => $published ? now()->subDays($data['days_ago'] ?? 0)->setTime(10, 0) : null,
                'cover' => $images->section($data['cover']),
                // Galeria sorteada entre os tipos do catálogo, sem repetir a capa; o antes e
                // depois (se houver) entra depois da primeira foto.
                'gallery' => $this->gallery($data, $images),
            ]);
        }
    }

    /**
     * @param  array{cover: string, gallery: array{kinds: list<string>, count: int}, compare?: array{0: string, 1: string, 2: string}}  $data
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function gallery(array $data, SeedImages $images): array
    {
        $photos = $images->galleryPhotos($data['gallery']['kinds'], $data['gallery']['count'], [$data['cover']]);

        if (! isset($data['compare'])) {
            return $photos;
        }

        [$before, $after, $caption] = $data['compare'];

        return [...array_slice($photos, 0, 1), $images->compare($before, $after, $caption), ...array_slice($photos, 1)];
    }
}
