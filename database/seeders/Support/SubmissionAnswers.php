<?php

namespace Database\Seeders\Support;

use App\Enums\FieldType;
use App\Support\Forms\FormAnswers;
use App\Support\Forms\FormConditions;
use App\Support\Value;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Respostas plausíveis para qualquer formulário, como o visitante enviaria: segue os
 * tipos e as condições (perguntas escondidas ficam de fora) e aceita respostas
 * forçadas por chave (ex.: "Como nos conheceu?" coerente com a origem da visita).
 */
final class SubmissionAnswers
{
    private Carbon $at;

    /** @var list<string> */
    private const array CITIES = ['São Paulo', 'Campinas', 'Curitiba', 'Florianópolis', 'Belo Horizonte', 'Porto Alegre', 'Santos', 'Sorocaba', 'Ribeirão Preto', 'Rio de Janeiro'];

    /**
     * Textos livres por formulário (nome do formulário).
     *
     * @var array<string, list<string>>
     */
    private const array MESSAGES = [
        'Projeto novo' => [
            'Somos um casal com dois filhos pequenos e queremos uma casa térrea, com quintal e uma cozinha grande integrada à sala.',
            'Preciso de uma sede para minha clínica: recepção, quatro consultórios e uma pequena sala de reuniões.',
            'Gostaria de uma casa com muita luz natural, um escritório para trabalhar de casa e espaço para receber os amigos.',
            'Queremos aproveitar a vista do terreno, que é inclinado. Três quartos, sendo uma suíte, e varanda gourmet.',
            'Casa para morar depois da aposentadoria: tudo no térreo, jardim e um ateliê de pintura.',
            'Galpão para a nossa marcenaria, com showroom na frente e área de produção nos fundos.',
        ],
        'Reforma' => [
            'Apartamento dos anos 80: quero integrar a cozinha à sala e trocar todo o piso. Banheiros também precisam de reforma.',
            'Comprei uma casa antiga e quero manter a fachada, mas modernizar o interior e fazer uma ampliação nos fundos.',
            'A loja precisa de uma nova vitrine e de um layout que facilite a circulação dos clientes.',
            'Infiltração no banheiro da suíte e quero aproveitar para refazer o banheiro inteiro.',
            'Vamos receber os pais para morar com a gente; precisamos adaptar um quarto e um banheiro para acessibilidade.',
        ],
        'Interiores' => [
            'Apartamento novo, entregue no contrapiso. Queremos marcenaria em todos os ambientes e um estilo aconchegante.',
            'Escritório de 120 m² para 15 pessoas: estações de trabalho, duas salas de reunião e um café.',
            'Quero renovar a sala e a varanda, aproveitando alguns móveis de família.',
            'Restaurante pequeno, 40 lugares, queremos um ambiente acolhedor com iluminação bem pensada.',
        ],
        'Contato geral' => [
            'Gostaria de saber se vocês fazem projetos fora de São Paulo e como funciona o atendimento a distância.',
            'Tenho interesse em um projeto de paisagismo para a área externa da minha casa.',
            'Vocês fazem laudo para regularização de imóvel na prefeitura?',
            'Sou estudante de arquitetura e gostaria de saber se há vagas de estágio.',
        ],
    ];

    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  array<string, mixed>  $forced  respostas cruas forçadas, por chave
     * @param  ?Carbon  $at  quando foi enviado (datas "futuras" e "passadas" partem daí)
     * @return list<array{key: string, label: string, value: mixed}>
     */
    public function data(array $groups, string $name, string $formName, array $forced = [], ?Carbon $at = null): array
    {
        $this->at = $at ?? now();
        $fieldsById = FormConditions::fieldsById($groups);
        $raw = [];
        $visible = [];
        $data = [];

        foreach ($groups as $group) {
            if (! FormConditions::passes($group, $fieldsById, $visible, $raw)) {
                continue;
            }

            foreach (is_array($group['fields'] ?? null) ? $group['fields'] : [] as $field) {
                /** @var array<string, mixed> $field */
                if (! FormConditions::passes($field, $fieldsById, $visible, $raw)) {
                    continue;
                }

                $key = Value::string($field['key'] ?? null);
                $visible[Value::string($field['id'] ?? null)] = true;
                $raw[$key] = array_key_exists($key, $forced) ? $forced[$key] : $this->answer($field, $name, $formName);
                $data[] = ['key' => $key, 'label' => Value::string($field['label'] ?? null), 'value' => FormAnswers::value($field, $raw[$key])];
            }
        }

        return $data;
    }

    /**
     * Resposta plausível (como chega do formulário), conforme o tipo e a chave.
     *
     * @param  array<string, mixed>  $field
     */
    private function answer(array $field, string $name, string $formName): mixed
    {
        $type = FieldType::tryFrom(Value::string($field['type'] ?? null));
        $key = Value::string($field['key'] ?? null);
        $options = array_values(array_map(Value::string(...), is_array($field['options'] ?? null) ? $field['options'] : []));

        // Perguntas opcionais às vezes ficam em branco.
        if (! ($field['required'] ?? false) && fake()->boolean(30)) {
            return null;
        }

        return match (true) {
            $type === FieldType::Email => Str::slug(Str::before($name, ' ').' '.Str::afterLast($name, ' '), '.').'@email.com',
            $type === FieldType::Tel => '('.Value::string(fake()->randomElement(['11', '19', '41', '48', '31', '51', '21'])).') 9'.fake()->numberBetween(1000, 9999).'-'.fake()->numberBetween(1000, 9999),
            $type === FieldType::Checkbox => fake()->boolean() ? '1' : null,
            $type === FieldType::Select, $type === FieldType::Choice => $options === [] ? null : Value::string(fake()->randomElement($options)),
            $type?->isMultiple() === true => $options === [] ? null : Arr::random($options, min(count($options), is_int($field['max_choices'] ?? null) ? $field['max_choices'] : 3, fake()->numberBetween(1, 3))),
            $type === FieldType::Number => $this->number($field, $key),
            $type === FieldType::Date => $this->date($field),
            $type === FieldType::Textarea => Value::string(fake()->randomElement(self::MESSAGES[$formName] ?? self::MESSAGES['Contato geral'])),
            $key === 'nome' => $name,
            $key === 'cidade' || str_starts_with($key, 'cidade') => Value::string(fake()->randomElement(self::CITIES)),
            str_starts_with($key, 'area') => fake()->numberBetween(6, 60) * 10 .' m²',
            default => Value::string(fake()->randomElement(['Sim', 'Ainda não sei', 'Prefiro conversar por telefone'])),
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
            'past' => $this->at->copy()->subMonths(fake()->numberBetween(1, 60)),
            default => $this->at->copy()->addMonths(fake()->numberBetween(1, 18)),
        };

        return ($field['date_mode'] ?? 'date') === 'month'
            ? ['month' => $date->format('n'), 'year' => $date->format('Y')]
            : $date->subDays(fake()->numberBetween(0, 27))->format('Y-m-d');
    }
}
