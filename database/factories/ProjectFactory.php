<?php

namespace Database\Factories;

use App\Enums\ProjectCategory;
use App\Enums\PublicationStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Casa '.fake()->unique()->lastName();

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'summary' => fake()->paragraph(),
            'description' => collect(range(1, 3))->map(fn (): string => '<p>'.fake()->paragraph().'</p>')->implode(''),
            'location' => fake()->city(),
            'year' => fake()->numberBetween(2015, 2026),
            'area' => fake()->randomFloat(2, 40, 600),
            'category' => fake()->randomElement(ProjectCategory::cases()),
            'status' => PublicationStatus::Draft,
            'published_at' => null,
            'sort_order' => 0,
            'is_featured' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PublicationStatus::Published,
            'published_at' => fake()->dateTimeBetween('-1 year', '-1 hour'),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PublicationStatus::Published,
            'published_at' => fake()->dateTimeBetween('+1 hour', '+1 month'),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }
}
