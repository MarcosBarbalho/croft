<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FormSubmission>
 */
class FormSubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'form_id' => Form::factory(),
            'form_version' => 1,
            'data' => [
                ['key' => 'name', 'label' => 'Nome', 'value' => fake()->name()],
                ['key' => 'email', 'label' => 'Email', 'value' => fake()->safeEmail()],
                ['key' => 'message', 'label' => 'Mensagem', 'value' => fake()->paragraph()],
            ],
            'ip' => fake()->ipv4(),
        ];
    }
}
