<?php

namespace Database\Factories;

use App\Models\ContactCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactCategory>
 */
class ContactCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'form_id' => null,
            'is_visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['is_visible' => false]);
    }
}
