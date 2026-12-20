<?php

namespace Database\Factories;

use App\Enums\PublicationStatus;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(6);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->paragraph(),
            'content' => collect(range(1, 4))->map(fn (): string => '<p>'.fake()->paragraph().'</p>')->implode(''),
            'meta_description' => fake()->text(150),
            'status' => PublicationStatus::Draft,
            'published_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PublicationStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PublicationStatus::Published,
            'published_at' => fake()->dateTimeBetween('-1 year', '-1 hour'),
        ]);
    }

    /**
     * Publicado, mas com data futura (agendado).
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PublicationStatus::Published,
            'published_at' => fake()->dateTimeBetween('+1 hour', '+1 month'),
        ]);
    }
}
