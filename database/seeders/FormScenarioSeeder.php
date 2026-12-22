<?php

namespace Database\Seeders;

use App\Enums\FieldType;
use App\Models\ContactCategory;
use App\Models\Form;
use App\Support\Forms\FormFields;
use App\Support\Value;
use Database\Seeders\Support\FormScenarios;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Formulários e categorias em situações variadas, para testar o painel e o dashboard:
 * formulários editados ao longo do ano (respostas em cada versão), um padrão antigo
 * substituído (com respostas, fora de uso), um sem uso e sem respostas, um rascunho
 * com várias versões e nenhuma resposta, formulários na lixeira (com e sem respostas),
 * uma categoria oculta com respostas antigas e uma categoria renomeada.
 */
class FormScenarioSeeder extends Seeder
{
    public function run(FormScenarios $scenarios): void
    {
        $this->history($scenarios);
        $this->legacyDefault($scenarios);
        $this->retiredCategory($scenarios);
        $this->unusedForms();

        $residential = ContactCategory::query()->where('slug', 'residencial')->first();

        if ($residential !== null) {
            $scenarios->renamed[$residential->id] = ['name' => 'Residência', 'until' => now()->subMonths(6)];
        }

        // Os formulários instalados existem desde o lançamento do site, há pouco mais de um ano.
        DB::table('forms')->whereIn('name', ['Projeto novo', 'Reforma', 'Interiores', 'Contato geral'])->update(['created_at' => now()->subMonths(13)]);
    }

    /**
     * "Projeto novo" está na versão 3 e "Reforma" na 2: as respostas antigas guardam
     * as perguntas da época (incluídas, renomeadas e removidas depois).
     */
    private function history(FormScenarios $scenarios): void
    {
        $newBuild = Form::query()->where('name', 'Projeto novo')->first();

        if ($newBuild !== null) {
            $current = $newBuild->groups;
            // v2: sem quartos e sem o grupo condicional; a área do terreno ficava no grupo do terreno.
            $v2 = $this->withoutFields($this->withoutGroup($current, 'Detalhes do terreno'), ['quartos']);
            $v2 = $this->withField($v2, 'O terreno', ['label' => 'Área do terreno', 'type' => FieldType::Number->value, 'required' => false, 'unit' => 'm²', 'key' => 'area_do_terreno']);
            // v1: perguntas mais simples (texto livre) e uma pergunta removida depois.
            $v1 = $this->withoutFields($v2, ['o_que_nao_pode_faltar']);
            $v1 = $this->replaceField($v1, 'area_construida_desejada', ['label' => 'Área construída desejada', 'type' => FieldType::Text->value, 'required' => false, 'placeholder' => 'Ex.: 250 m²']);
            $v1 = $this->replaceField($v1, 'quando_quer_comecar', ['label' => 'Quando quer começar?', 'type' => FieldType::Select->value, 'required' => true, 'options' => ['Nos próximos 3 meses', 'Em 3 a 6 meses', 'Em 6 a 12 meses', 'Ainda não sei']]);
            $v1 = $this->withField($v1, 'O terreno', ['label' => 'Já tem projeto aprovado na prefeitura?', 'type' => FieldType::Choice->value, 'required' => false, 'options' => ['Sim', 'Não', 'Não sei']]);

            $scenarios->versions[$newBuild->id] = [
                ['version' => 1, 'until' => now()->subMonths(8), 'groups' => FormFields::normalize($v1)],
                ['version' => 2, 'until' => now()->subMonths(3), 'groups' => FormFields::normalize($v2)],
            ];
            $this->setVersion($newBuild, 3, now()->subMonths(3));
        }

        $renovation = Form::query()->where('name', 'Reforma')->first();

        if ($renovation !== null) {
            $v1 = $this->withoutFields($renovation->groups, ['quais_instalacoes', 'ate_quando_a_obra_precisa_terminar']);
            $v1 = $this->replaceField($v1, 'quais_ambientes', ['label' => 'Quais ambientes?', 'type' => FieldType::Text->value, 'required' => false, 'placeholder' => 'Ex.: cozinha e banheiro social']);

            $scenarios->versions[$renovation->id] = [
                ['version' => 1, 'until' => now()->subMonths(5), 'groups' => FormFields::normalize($v1)],
            ];
            $this->setVersion($renovation, 2, now()->subMonths(5));
        }
    }

    /**
     * Padrão antigo: usado em "Outro" até 7 meses atrás, hoje fora do site, com respostas.
     */
    private function legacyDefault(FormScenarios $scenarios): void
    {
        $form = $this->createForm('Triagem 2025', [
            ['title' => 'Sobre você', 'fields' => [
                ['label' => 'Nome', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true, 'half' => true],
                ['label' => 'Telefone', 'type' => 'tel', 'required' => false, 'half' => true],
            ]],
            ['title' => 'Seu pedido', 'fields' => [
                ['label' => 'Cidade', 'type' => 'text', 'required' => true],
                ['label' => 'Conte sobre o seu projeto', 'type' => 'textarea', 'required' => true],
                ['label' => 'Como nos conheceu?', 'type' => 'select', 'required' => false, 'options' => ['Instagram', 'Indicação', 'Google', 'Outro']],
            ]],
        ], version: 2, createdAt: now()->subMonths(13), updatedAt: now()->subMonths(10));

        $scenarios->legacyDefault = $form;
        $scenarios->legacyUntil = now()->subMonths(7);
    }

    /**
     * "Consultoria": categoria oculta há 5 meses, com respostas num formulário que
     * depois foi para a lixeira.
     */
    private function retiredCategory(FormScenarios $scenarios): void
    {
        $form = $this->createForm('Consultoria rápida', [
            ['title' => 'Sobre você', 'fields' => [
                ['label' => 'Nome', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true],
            ]],
            ['title' => 'A consultoria', 'fields' => [
                ['label' => 'Assunto', 'type' => 'choice', 'required' => true, 'options' => ['Compra de imóvel', 'Viabilidade de terreno', 'Regularização', 'Outro']],
                ['label' => 'Formato', 'type' => 'choice', 'required' => true, 'options' => ['Online', 'Presencial']],
                ['label' => 'Conte rapidamente', 'type' => 'textarea', 'required' => true],
            ]],
        ], createdAt: now()->subMonths(12), updatedAt: now()->subMonths(5), deletedAt: now()->subMonths(4));

        $category = ContactCategory::query()->firstOrCreate(['slug' => 'consultoria'], [
            'name' => 'Consultoria',
            'sort' => 99,
            'is_visible' => false,
        ]);

        $scenarios->retiredCategory = $category;
        $scenarios->retiredForm = $form;
        $scenarios->retiredFrom = now()->subMonths(12);
        $scenarios->retiredUntil = now()->subMonths(5);
    }

    /**
     * Sem respostas: um pronto mas sem uso, um rascunho com várias versões e um na lixeira.
     */
    private function unusedForms(): void
    {
        $this->createForm('Paisagismo', [
            ['title' => 'Sobre você', 'fields' => [
                ['label' => 'Nome', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true],
            ]],
            ['title' => 'A área externa', 'fields' => [
                ['label' => 'Tamanho da área', 'type' => 'number', 'required' => false, 'unit' => 'm²'],
                ['label' => 'O que você quer no jardim?', 'type' => 'multi_choice', 'required' => false, 'options' => ['Horta', 'Piscina', 'Deck', 'Pergolado', 'Iluminação', 'Irrigação']],
                ['label' => 'Conte mais', 'type' => 'textarea', 'required' => false],
            ]],
        ], createdAt: now()->subMonth(), updatedAt: now()->subMonth());

        $this->createForm('Eventos e palestras', [
            ['title' => 'Sobre o evento', 'fields' => [
                ['label' => 'Nome', 'type' => 'text', 'required' => true],
                ['label' => 'Email', 'type' => 'email', 'required' => true],
                ['label' => 'Data do evento', 'type' => 'date', 'required' => true, 'date_range' => 'future'],
                ['label' => 'Público esperado', 'type' => 'number', 'required' => false, 'range' => true, 'unit' => 'pessoas'],
            ]],
        ], version: 4, createdAt: now()->subWeeks(6), updatedAt: now()->subDays(3));

        $this->createForm('Teste do Rafael', [
            ['title' => null, 'fields' => [
                ['label' => 'Pergunta de teste', 'type' => 'text', 'required' => false],
            ]],
        ], version: 3, createdAt: now()->subMonths(9), updatedAt: now()->subMonths(9), deletedAt: now()->subMonths(2));
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     */
    private function createForm(string $name, array $groups, int $version = 1, ?Carbon $createdAt = null, ?Carbon $updatedAt = null, ?Carbon $deletedAt = null): Form
    {
        $form = Form::query()->create(['name' => $name, 'groups' => $groups, 'notification_email' => 'contato@croftarquitetura.com.br']);

        // Datas e versão da história, sem disparar os eventos do model.
        DB::table('forms')->where('id', $form->id)->update([
            'version' => $version,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $updatedAt ?? now(),
            'deleted_at' => $deletedAt,
        ]);

        return $form->refresh();
    }

    private function setVersion(Form $form, int $version, Carbon $updatedAt): void
    {
        DB::table('forms')->where('id', $form->id)->update(['version' => $version, 'updated_at' => $updatedAt]);
        $form->refresh();
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @return list<array<string, mixed>>
     */
    private function withoutGroup(array $groups, string $title): array
    {
        return array_values(array_filter($groups, fn (array $group): bool => ($group['title'] ?? null) !== $title));
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  list<string>  $keys
     * @return list<array<string, mixed>>
     */
    private function withoutFields(array $groups, array $keys): array
    {
        return array_map(function (array $group) use ($keys): array {
            $group['fields'] = array_values(array_filter(
                is_array($group['fields'] ?? null) ? $group['fields'] : [],
                fn (mixed $field): bool => is_array($field) && ! in_array($field['key'] ?? null, $keys, true),
            ));

            return $group;
        }, $groups);
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  array<string, mixed>  $field
     * @return list<array<string, mixed>>
     */
    private function withField(array $groups, string $groupTitle, array $field): array
    {
        return array_map(function (array $group) use ($groupTitle, $field): array {
            if (($group['title'] ?? null) === $groupTitle) {
                $group['fields'] = [...(is_array($group['fields'] ?? null) ? $group['fields'] : []), $field];
            }

            return $group;
        }, $groups);
    }

    /**
     * Troca a pergunta mantendo a chave (como o painel faz ao editar).
     *
     * @param  list<array<string, mixed>>  $groups
     * @param  array<string, mixed>  $replacement
     * @return list<array<string, mixed>>
     */
    private function replaceField(array $groups, string $key, array $replacement): array
    {
        return array_map(function (array $group) use ($key, $replacement): array {
            $group['fields'] = array_map(
                fn (mixed $field): mixed => is_array($field) && ($field['key'] ?? null) === $key
                    ? [...$replacement, 'key' => $key, 'id' => Value::string($field['id'] ?? null)]
                    : $field,
                is_array($group['fields'] ?? null) ? $group['fields'] : [],
            );

            return $group;
        }, $groups);
    }
}
