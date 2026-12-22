<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Settings\ContactSettings;
use App\Support\Forms\FormAnswers;
use App\Support\Forms\FormConditions;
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
                'data' => $this->data($form, $name),
                'ip' => fake()->ipv4(),
                'consented_at' => $sentAt = now()->subDays(fake()->numberBetween(0, 45))->subMinutes(fake()->numberBetween(0, 600)),
            ])->forceFill(['created_at' => $sentAt])->save();
        }
    }

    /**
     * Respostas na ordem do formulário, como o visitante enviaria: perguntas que as
     * condições escondem ficam de fora.
     *
     * @return list<array{key: string, label: string, value: mixed}>
     */
    private function data(Form $form, string $name): array
    {
        $fieldsById = FormConditions::fieldsById($form->groups);
        $raw = [];
        $visible = [];
        $data = [];

        foreach ($form->groups as $group) {
            if (! FormConditions::passes($group, $fieldsById, $visible, $raw)) {
                continue;
            }

            foreach ($group['fields'] as $field) {
                if (! FormConditions::passes($field, $fieldsById, $visible, $raw)) {
                    continue;
                }

                $key = Value::string($field['key']);
                $visible[Value::string($field['id'] ?? null)] = true;
                $raw[$key] = $this->answer($field, $name, $form->name);
                $data[] = ['key' => $key, 'label' => Value::string($field['label']), 'value' => FormAnswers::value($field, $raw[$key])];
            }
        }

        return $data;
    }

    /**
     * Resposta plausível para a pergunta (como chega do formulário), conforme o tipo e a chave.
     *
     * @param  array<string, mixed>  $field
     */
    private function answer(array $field, string $name, string $formName): mixed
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
            $type === FieldType::Checkbox => fake()->boolean() ? '1' : null,
            $type === FieldType::Select, $type === FieldType::Choice => $options === [] ? null : Value::string(fake()->randomElement($options)),
            $type?->isMultiple() === true => $options === [] ? null : Arr::random($options, min(count($options), is_int($field['max_choices'] ?? null) ? $field['max_choices'] : 3, fake()->numberBetween(1, 3))),
            $type === FieldType::Number => $this->number($field, $key),
            $type === FieldType::Date => $this->date($field),
            $type === FieldType::Textarea => Value::string(fake()->randomElement(self::MESSAGES[$formName] ?? self::MESSAGES['Contato geral'])),
            $key === 'nome' => $name,
            $key === 'cidade' => Value::string(fake()->randomElement(self::CITIES)),
            default => null,
        };
    }

    /**
     * Número (ou faixa) dentro dos limites da pergunta; áreas em dezenas de m².
     *
     * @param  array<string, mixed>  $field
     * @return string|array{from: string, to: string}
     */
    private function number(array $field, string $key): string|array
    {
        $min = is_numeric($field['min'] ?? null) ? (int) ceil(+$field['min']) : 0;
        $max = is_numeric($field['max'] ?? null) ? (int) floor(+$field['max']) : $min + 400;
        $pick = fn (): int => str_contains($key, 'area')
            ? max($min, fake()->numberBetween(max(1, intdiv($min, 10)), max(2, intdiv($max, 10))) * 10)
            : fake()->numberBetween($min, min($max, $min + 5));

        if (! ($field['range'] ?? false)) {
            return (string) $pick();
        }

        $from = $pick();

        return ['from' => (string) $from, 'to' => (string) ($from + fake()->numberBetween(2, 8) * 10)];
    }

    /**
     * Data (ou mês e ano) no período da pergunta.
     *
     * @param  array<string, mixed>  $field
     * @return string|array{month: string, year: string}
     */
    private function date(array $field): string|array
    {
        $date = match ($field['date_range'] ?? 'any') {
            'past' => now()->subMonths(fake()->numberBetween(1, 60)),
            default => now()->addMonths(fake()->numberBetween(1, 18)),
        };

        return ($field['date_mode'] ?? 'date') === 'month'
            ? ['month' => $date->format('n'), 'year' => $date->format('Y')]
            : $date->subDays(fake()->numberBetween(0, 27))->format('Y-m-d');
    }
}
