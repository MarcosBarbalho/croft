<?php

use App\Support\Forms\FormFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tipos de projeto e formulários com que o site sai instalado (textos em
 * lang/pt_BR/forms.php, chave presets): Residencial e Comercial usam "Projeto
 * novo"; Reforma e Interiores têm formulário próprio; "Outro" usa o padrão, curto.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->refreshUntouchedDefaultForm();

        $formIds = [];

        foreach ($this->presets('forms') as $key => $form) {
            $formIds[$key] = $this->createForm($form);
        }

        foreach (array_values($this->presets('categories')) as $index => $category) {
            $name = is_string($category['name'] ?? null) ? $category['name'] : null;

            if ($name === null) {
                continue;
            }

            $formId = $formIds[is_string($category['form'] ?? null) ? $category['form'] : ''] ?? null;
            $slug = Str::slug($name);
            $existing = DB::table('contact_categories')->where('slug', $slug)->first();

            if ($existing !== null) {
                // Categoria já existente: ganha o formulário só se ainda usava o padrão.
                DB::table('contact_categories')->where('id', $existing->id)->update([
                    'form_id' => $existing->form_id ?? $formId,
                    'sort' => $index + 1,
                ]);

                continue;
            }

            DB::table('contact_categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'form_id' => $formId,
                'sort' => $index + 1,
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $slugs = array_map(fn (array $category): string => Str::slug(is_string($category['name'] ?? null) ? $category['name'] : ''), $this->presets('categories'));
        $names = array_map(fn (array $form): mixed => $form['name'] ?? null, $this->presets('forms'));

        DB::table('contact_categories')->whereIn('slug', $slugs)->whereNotExists(
            fn (Builder $query): Builder => $query->from('form_submissions')->whereColumn('form_submissions.contact_category_id', 'contact_categories.id'),
        )->delete();

        DB::table('forms')->whereIn('name', array_filter($names, 'is_string'))->whereNotExists(
            fn (Builder $query): Builder => $query->from('form_submissions')->whereColumn('form_submissions.form_id', 'forms.id'),
        )->delete();
    }

    /**
     * O formulário padrão passa a ser o curto, se o cliente ainda não mexeu nele (versão 1).
     */
    private function refreshUntouchedDefaultForm(): void
    {
        $payload = DB::table('settings')->where('group', 'contact')->where('name', 'form_id')->value('payload');
        $defaultId = json_decode(is_string($payload) ? $payload : 'null');

        if (! is_int($defaultId)) {
            return;
        }

        $default = trans('forms.default', [], 'pt_BR');
        $groups = is_array($default) && is_array($default['groups'] ?? null) ? $default['groups'] : [];

        DB::table('forms')->where('id', $defaultId)->where('version', 1)->whereNull('deleted_at')->update([
            'name' => is_array($default) && is_string($default['name'] ?? null) ? $default['name'] : 'Contato',
            'groups' => json_encode(FormFields::normalize($groups)),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<mixed>  $form
     */
    private function createForm(array $form): int
    {
        return DB::table('forms')->insertGetId([
            'name' => is_string($form['name'] ?? null) ? $form['name'] : 'Formulário',
            'groups' => json_encode(FormFields::normalize(is_array($form['groups'] ?? null) ? $form['groups'] : [])),
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<array-key, array<mixed>>
     */
    private function presets(string $key): array
    {
        $presets = trans("forms.presets.{$key}", [], 'pt_BR');

        return is_array($presets) ? array_filter($presets, 'is_array') : [];
    }
};
