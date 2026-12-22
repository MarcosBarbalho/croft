<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Project;
use App\Support\Value;
use Illuminate\Database\Seeder;

/**
 * Sugestões de exemplo entre posts e projetos (database/seeders/content/suggestions.php).
 * Roda depois dos posts e projetos, porque liga uns aos outros pelos títulos.
 */
class SuggestionSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{posts: array<string, array{posts: list<string>, projects: list<string>}>, projects: array<string, array{posts: list<string>, projects: list<string>}>} $suggestions */
        $suggestions = require database_path('seeders/content/suggestions.php');

        foreach ($suggestions['posts'] as $title => $suggested) {
            Post::query()->where('title', $title)->first()?->update($this->ids($suggested));
        }

        foreach ($suggestions['projects'] as $title => $suggested) {
            Project::query()->where('title', $title)->first()?->update($this->ids($suggested));
        }
    }

    /**
     * @param  array{posts: list<string>, projects: list<string>}  $suggested
     * @return array{suggested_post_ids: list<int>, suggested_project_ids: list<int>}
     */
    private function ids(array $suggested): array
    {
        return [
            'suggested_post_ids' => array_values(array_filter(array_map(fn (string $title): int => Value::int(Post::query()->where('title', $title)->value('id')), $suggested['posts']))),
            'suggested_project_ids' => array_values(array_filter(array_map(fn (string $title): int => Value::int(Project::query()->where('title', $title)->value('id')), $suggested['projects']))),
        ];
    }
}
