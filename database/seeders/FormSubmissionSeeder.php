<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Settings\ContactSettings;
use App\Support\Value;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Respostas de exemplo para os formulários instalados, espalhadas pelas
 * categorias e pelos últimos 45 dias (para o painel de triagem).
 */
class FormSubmissionSeeder extends Seeder
{
    private const int COUNT = 18;

    /** @var list<string> */
    private const array CITIES = ['São Paulo', 'Campinas', 'Curitiba', 'Florianópolis', 'Belo Horizonte', 'Porto Alegre', 'Santos', 'Sorocaba'];

    /**
     * Textos livres por formulário (nome do formulário instalado).
     *
     * @var array<string, list<string>>
     */
    private const array MESSAGES = [
        'Projeto novo' => [
            'Somos um casal com dois filhos pequenos e queremos uma casa térrea, com quintal e uma cozinha grande integrada à sala.',
            'Preciso de uma sede para minha clínica: recepção, quatro consultórios e uma pequena sala de reuniões.',
            'Gostaria de uma casa com muita luz natural, um escritório para trabalhar de casa e espaço para receber os amigos.',
            'Queremos aproveitar a vista do terreno, que é inclinado. Três quartos, sendo uma suíte, e varanda gourmet.',
        ],
        'Reforma' => [
            'Apartamento dos anos 80: quero integrar a cozinha à sala e trocar todo o piso. Banheiros também precisam de reforma.',
            'Comprei uma casa antiga e quero manter a fachada, mas modernizar o interior e fazer uma ampliação nos fundos.',
            'A loja precisa de uma nova vitrine e de um layout que facilite a circulação dos clientes.',
        ],
        'Interiores' => [
            'Apartamento novo, entregue no contrapiso. Queremos marcenaria em todos os ambientes e um estilo aconchegante.',
            'Escritório de 120 m² para 15 pessoas: estações de trabalho, duas salas de reunião e um café.',
            'Quero renovar a sala e a varanda, aproveitando alguns móveis de família.',
        ],
        'Contato geral' => [
            'Gostaria de saber se vocês fazem projetos fora de São Paulo e como funciona o atendimento a distância.',
            'Tenho interesse em um projeto de paisagismo para a área externa da minha casa.',
        ],
    ];

    public function run(): void
    {
        $default = Form::find(app(ContactSettings::class)->form_id);

        /** @var list<array{0: ContactCategory|null, 1: Form}> $choices categoria (null = "Outro") e formulário */
        $choices = [];

        foreach (ContactCategory::query()->visible()->with('form')->get() as $category) {
            if (($form = $category->form ?? $default) !== null) {
                $choices[] = [$category, $form];
            }
        }

        if ($default !== null) {
            $choices[] = [null, $default];
        }

        if ($choices === []) {
            return;
        }

        foreach (range(1, self::COUNT) as $index) {
            /** @var array{0: ContactCategory|null, 1: Form} $choice */
            $choice = Arr::random($choices);
            [$category, $form] = $choice;
            $name = fake()->firstName().' '.fake()->lastName();

            FormSubmission::create([
                'form_id' => $form->id,
                'form_version' => $form->version,
                'contact_category_id' => $category?->id,
                'category_name' => $category->name ?? 'Outro',
                'data' => array_map(fn (array $field): array => [
                    'key' => $field['key'],
                    'label' => $field['label'],
                    'value' => $this->answer($field, $name, $form->name),
                ], $form->fields()),
                'ip' => fake()->ipv4(),
                'consented_at' => $sentAt = now()->subDays(fake()->numberBetween(0, 45))->subMinutes(fake()->numberBetween(0, 600)),
            ])->forceFill(['created_at' => $sentAt])->save();
        }
    }

    /**
     * Resposta plausível para a pergunta, conforme o tipo e a chave.
     *
     * @param  array<string, mixed>  $field
     */
    private function answer(array $field, string $name, string $formName): bool|string|null
    {
        $type = FieldType::tryFrom(Value::string($field['type'] ?? null));
        $key = Value::string($field['key'] ?? null);
        $options = is_array($field['options'] ?? null) ? $field['options'] : [];

        // Perguntas opcionais às vezes ficam em branco.
        if (! $field['required'] && fake()->boolean(30)) {
            return null;
        }

        return match (true) {
            $type === FieldType::Email => Str::slug(Str::before($name, ' ').' '.Str::afterLast($name, ' '), '.').'@email.com',
            $type === FieldType::Tel => '('.Value::string(fake()->randomElement(['11', '19', '41', '48', '31', '51'])).') 9'.fake()->numberBetween(1000, 9999).'-'.fake()->numberBetween(1000, 9999),
            $type === FieldType::Checkbox => fake()->boolean(),
            $type === FieldType::Select, $type === FieldType::Choice => $options === [] ? null : Value::string(fake()->randomElement($options)),
            $type === FieldType::Textarea => Value::string(fake()->randomElement(self::MESSAGES[$formName] ?? self::MESSAGES['Contato geral'])),
            $key === 'nome' => $name,
            $key === 'cidade' => Value::string(fake()->randomElement(self::CITIES)),
            str_starts_with($key, 'area') => fake()->numberBetween(6, 60) * 10 .' m²',
            $key === 'quais_ambientes' => Value::string(fake()->randomElement(['Cozinha e sala', 'Banheiros e lavanderia', 'Sala, cozinha e suíte', 'Todos os quartos'])),
            default => null,
        };
    }
}
