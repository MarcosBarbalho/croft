<?php

namespace Database\Seeders\Support;

use App\Models\ContactCategory;
use App\Models\Form;
use App\Support\Value;
use Illuminate\Support\Carbon;

/**
 * História dos formulários e categorias, montada pelo FormScenarioSeeder e usada
 * pelo TrafficSeeder para que cada resposta antiga use o formulário, a versão e o
 * nome de categoria da época.
 */
final class FormScenarios
{
    /**
     * Versões antigas por formulário (a atual vale depois da última data).
     *
     * @var array<int, list<array{version: int, until: Carbon, groups: list<array<string, mixed>>}>>
     */
    public array $versions = [];

    /**
     * Nomes antigos por categoria.
     *
     * @var array<int, array{name: string, until: Carbon}>
     */
    public array $renamed = [];

    /** Formulário padrão antigo ("Outro" usava este até a data). */
    public ?Form $legacyDefault = null;

    public ?Carbon $legacyUntil = null;

    /** Categoria hoje oculta, com respostas antigas num formulário hoje na lixeira. */
    public ?ContactCategory $retiredCategory = null;

    public ?Form $retiredForm = null;

    public ?Carbon $retiredFrom = null;

    public ?Carbon $retiredUntil = null;

    /**
     * Versão e perguntas do formulário numa data.
     *
     * @return array{version: int, groups: list<array<string, mixed>>}
     */
    public function formAt(Form $form, Carbon $at): array
    {
        foreach ($this->versions[$form->id] ?? [] as $version) {
            if ($at->lt($version['until'])) {
                return ['version' => $version['version'], 'groups' => $version['groups']];
            }
        }

        return ['version' => $form->version, 'groups' => $form->groups];
    }

    public function categoryNameAt(ContactCategory $category, Carbon $at): string
    {
        $old = $this->renamed[$category->id] ?? null;

        return $old !== null && $at->lt($old['until']) ? $old['name'] : Value::string($category->name);
    }
}
