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
            'fields' => [
                ['key' => 'name', 'label' => 'Nome', 'type' => FieldType::Text->value, 'required' => true],
                ['key' => 'email', 'label' => 'Email', 'type' => FieldType::Email->value, 'required' => true],
                ['key' => 'phone', 'label' => 'Telefone', 'type' => FieldType::Tel->value, 'required' => false],
                ['key' => 'service', 'label' => 'Serviço', 'type' => FieldType::Select->value, 'required' => false, 'options' => ['Projeto residencial', 'Projeto comercial', 'Interiores']],
                ['key' => 'message', 'label' => 'Mensagem', 'type' => FieldType::Textarea->value, 'required' => true],
            ],
            'notification_email' => fake()->safeEmail(),
        ];
    }
}
