<?php

namespace Database\Seeders;

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Support\Projects\ProjectGallery;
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
        /** @var list<array{title: string, summary: string, description: string, location: string, year: int, area: int, category: string, situation: string, status: string, days_ago: int|null, cover: string, gallery: array{kinds: list<string>, count: int}}> $projects */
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
                // Galeria sorteada entre os tipos do catálogo, sem repetir a capa.
                'gallery' => array_map(fn (string $name): array => [
                    'type' => ProjectGallery::PHOTO,
                    'data' => ['image' => $images->section($name), 'caption' => $images->caption($name)],
                ], $images->random($data['gallery']['kinds'], $data['gallery']['count'], [$data['cover']])),
            ]);
        }
    }
}
