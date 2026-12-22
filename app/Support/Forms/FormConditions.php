<?php

namespace App\Support\Forms;

use App\Enums\FieldType;
use App\Support\Value;

/**
 * Lógica condicional dos formulários: grupos e perguntas que só aparecem conforme
 * respostas anteriores. Cada condição aponta para uma pergunta de opções (ou caixa
 * de marcar) e lista os valores que a liberam; as condições se combinam com "e"
 * (todas) ou "ou" (qualquer uma). Uma pergunta escondida não conta como resposta,
 * então quem depende dela também some. O site repete esta regra no navegador
 * (resources/js/components/form-logic.js).
 */
final class FormConditions
{
    /** Valores de uma caixa de marcar usada como condição. */
    public const string YES = 'yes';

    public const string NO = 'no';

    /**
     * Valores possíveis de uma pergunta usada como condição.
     *
     * @param  array<string, mixed>  $field
     * @return list<string>
     */
    public static function values(array $field): array
    {
        $type = FieldType::tryFrom(Value::string($field['type'] ?? null));

        if ($type === FieldType::Checkbox) {
            return [self::YES, self::NO];
        }

        return $type?->hasOptions() ? array_values(array_map(Value::string(...), is_array($field['options'] ?? null) ? $field['options'] : [])) : [];
    }

    /**
     * Valores para o painel: as opções, ou Sim/Não na caixa de marcar.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, string>
     */
    public static function valueLabels(array $field): array
    {
        $labels = [];

        foreach (self::values($field) as $value) {
            $labels[$value] = match (true) {
                ($field['type'] ?? null) !== FieldType::Checkbox->value => $value,
                $value === self::YES => __('forms.conditions.checked'),
                default => __('forms.conditions.unchecked'),
            };
        }

        return $labels;
    }

    /**
     * Perguntas que podem servir de condição: as anteriores à pergunta (ou ao grupo)
     * em edição. Aceita o estado cru do painel (listas com chaves quaisquer).
     *
     * @param  array<mixed>  $groups
     * @param  list<string>  $stopAt  ids que marcam onde parar (a pergunta ou as do grupo)
     * @return array<string, array<string, mixed>> por id
     */
    public static function targets(array $groups, array $stopAt): array
    {
        $targets = [];

        foreach ($groups as $group) {
            foreach (is_array($group) && is_array($group['fields'] ?? null) ? $group['fields'] : [] as $field) {
                if (! is_array($field)) {
                    continue;
                }

                $id = Value::string($field['id'] ?? null);

                if (in_array($id, $stopAt, true)) {
                    return $targets;
                }

                $type = FieldType::tryFrom(Value::string($field['type'] ?? null));

                if ($id !== '' && $type?->canBeCondition() && filled($field['label'] ?? null)) {
                    /** @var array<string, mixed> $field */
                    $targets[$id] = $field;
                }
            }
        }

        return $targets;
    }

    /**
     * Perguntas visíveis com estas respostas, na ordem.
     *
     * @param  list<array<string, mixed>>  $groups
     * @param  array<mixed>  $answers  respostas cruas, por chave
     * @return list<array<string, mixed>>
     */
    public static function visibleFields(array $groups, array $answers): array
    {
        $visibility = self::visibility($groups, $answers);

        return array_values(array_filter(FormFields::flatten($groups), fn (array $field): bool => $visibility['fields'][Value::string($field['id'] ?? null)] ?? false));
    }

    /**
     * O que aparece com estas respostas: cada grupo (pela posição) e cada pergunta (pelo id).
     *
     * @param  list<array<string, mixed>>  $groups
     * @param  array<mixed>  $answers
     * @return array{groups: list<bool>, fields: array<string, bool>}
     */
    public static function visibility(array $groups, array $answers): array
    {
        $fieldsById = self::fieldsById($groups);
        /** @var array<string, true> $visible ids das perguntas visíveis até aqui */
        $visible = [];
        $result = ['groups' => [], 'fields' => []];

        foreach ($groups as $group) {
            $groupVisible = self::passes($group, $fieldsById, $visible, $answers);
            $result['groups'][] = $groupVisible;

            foreach (is_array($group['fields'] ?? null) ? $group['fields'] : [] as $field) {
                if (! is_array($field)) {
                    continue;
                }

                /** @var array<string, mixed> $field */
                $id = Value::string($field['id'] ?? null);
                $result['fields'][$id] = $groupVisible && self::passes($field, $fieldsById, $visible, $answers);

                if ($result['fields'][$id]) {
                    $visible[$id] = true;
                }
            }
        }

        return $result;
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @return array<string, array<string, mixed>>
     */
    public static function fieldsById(array $groups): array
    {
        $fieldsById = [];

        foreach (FormFields::flatten($groups) as $field) {
            $fieldsById[Value::string($field['id'] ?? null)] = $field;
        }

        return $fieldsById;
    }

    /**
     * Resposta crua como lista de valores comparáveis às condições.
     *
     * @param  array<string, mixed>  $field
     * @return list<string>
     */
    public static function answerValues(array $field, mixed $answer): array
    {
        if (($field['type'] ?? null) === FieldType::Checkbox->value) {
            return [filter_var($answer, FILTER_VALIDATE_BOOLEAN) ? self::YES : self::NO];
        }

        $values = is_array($answer) ? $answer : [$answer];

        return array_values(array_filter(array_map(fn (mixed $value): string => trim(Value::string($value)), $values), fn (string $value): bool => $value !== ''));
    }

    /**
     * Condições no formato do site: a chave da pergunta (o nome do campo no HTML),
     * o jeito de ler a resposta e os valores. Null quando não há condição.
     *
     * @param  array<string, mixed>  $item  grupo ou pergunta
     * @param  array<string, array<string, mixed>>  $fieldsById
     * @return array{match: string, rules: list<array{key: string, kind: string, values: list<string>}>}|null
     */
    public static function forView(array $item, array $fieldsById): ?array
    {
        $rules = [];

        foreach (self::rules($item) as $condition) {
            $target = $fieldsById[$condition['field']] ?? null;

            if ($target !== null) {
                $type = FieldType::tryFrom(Value::string($target['type'] ?? null));
                $rules[] = [
                    'key' => Value::string($target['key'] ?? null),
                    'kind' => match (true) {
                        $type === FieldType::Checkbox => 'checkbox',
                        $type?->isMultiple() === true => 'multiple',
                        default => 'single',
                    },
                    'values' => $condition['values'],
                ];
            }
        }

        return $rules === [] ? null : ['match' => Value::string($item['match'] ?? 'all'), 'rules' => $rules];
    }

    /**
     * Se o grupo ou a pergunta aparece. Sem condições, sempre.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, array<string, mixed>>  $fieldsById
     * @param  array<string, true>  $visible
     * @param  array<mixed>  $answers
     */
    public static function passes(array $item, array $fieldsById, array $visible, array $answers): bool
    {
        $rules = self::rules($item);

        if ($rules === []) {
            return true;
        }

        $results = array_map(function (array $condition) use ($fieldsById, $visible, $answers): bool {
            $target = $fieldsById[$condition['field']] ?? null;

            // Pergunta escondida (ou removida) não libera nada.
            if ($target === null || ! isset($visible[$condition['field']])) {
                return false;
            }

            $answer = self::answerValues($target, $answers[Value::string($target['key'] ?? null)] ?? null);

            return array_intersect($answer, $condition['values']) !== [];
        }, $rules);

        return ($item['match'] ?? 'all') === 'any' ? in_array(true, $results, true) : ! in_array(false, $results, true);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<array{field: string, values: list<string>}>
     */
    private static function rules(array $item): array
    {
        $rules = [];

        foreach (is_array($item['conditions'] ?? null) ? $item['conditions'] : [] as $condition) {
            if (is_array($condition) && is_array($condition['values'] ?? null)) {
                $rules[] = [
                    'field' => Value::string($condition['field'] ?? null),
                    'values' => array_values(array_map(Value::string(...), $condition['values'])),
                ];
            }
        }

        return $rules;
    }
}
