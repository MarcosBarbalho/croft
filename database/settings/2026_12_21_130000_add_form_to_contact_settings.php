<?php

use App\Support\Forms\FormFields;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Formulário mostrado na página Contato. Cria o formulário de triagem padrão
 * (textos em lang/pt_BR/forms.php) para o site já sair com ele pronto.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $groups = trans('forms.default.groups', [], 'pt_BR');

        $formId = DB::table('forms')->insertGetId([
            'name' => trans('forms.default.name', [], 'pt_BR'),
            'groups' => json_encode(FormFields::normalize(is_array($groups) ? $groups : [])),
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->migrator->add('contact.form_id', $formId);
    }

    public function down(): void
    {
        $this->migrator->delete('contact.form_id');
    }
};
