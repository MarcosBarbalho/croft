<?php

namespace Database\Factories;

use App\Enums\FieldType;
use App\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Contato',
            'groups' => [
                ['title' => 'Sobre você', 'fields' => [
                    ['label' => 'Nome', 'type' => FieldType::Text->value, 'required' => true],
                    ['label' => 'Email', 'type' => FieldType::Email->value, 'required' => true, 'half' => true],
                    ['label' => 'Telefone', 'type' => FieldType::Tel->value, 'required' => false, 'half' => true],
                ]],
                ['title' => 'Sobre o projeto', 'fields' => [
                    ['label' => 'Tipo de projeto', 'type' => FieldType::Choice->value, 'required' => true, 'request_type' => true, 'options' => ['Residencial', 'Comercial', 'Interiores']],
                    ['label' => 'Mensagem', 'type' => FieldType::Textarea->value, 'required' => true],
                ]],
            ],
            'notification_email' => fake()->safeEmail(),
        ];
    }
}
