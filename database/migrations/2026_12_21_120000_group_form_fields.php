<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Os campos passam a ficar em grupos numerados (como no formulário do Contato):
     * [{title, fields: [{key, label, type, required, placeholder, options, half, request_type}]}].
     */
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->renameColumn('fields', 'groups');
        });

        // Formulários antigos (lista simples) viram um grupo sem título.
        DB::table('forms')->orderBy('id')->each(function (object $form): void {
            $fields = json_decode(is_string($form->groups) ? $form->groups : '[]', true);

            if (is_array($fields) && array_is_list($fields) && is_array($fields[0] ?? null) && isset($fields[0]['type'])) {
                DB::table('forms')->where('id', $form->id)->update(['groups' => json_encode([['title' => null, 'fields' => $fields]])]);
            }
        });
    }

    public function down(): void
    {
        DB::table('forms')->orderBy('id')->each(function (object $form): void {
            $groups = json_decode(is_string($form->groups) ? $form->groups : '[]', true);
            $fields = collect(is_array($groups) ? $groups : [])->flatMap(fn (mixed $group): array => is_array($group) && is_array($group['fields'] ?? null) ? $group['fields'] : [])->values();

            DB::table('forms')->where('id', $form->id)->update(['groups' => $fields->toJson()]);
        });

        Schema::table('forms', function (Blueprint $table) {
            $table->renameColumn('groups', 'fields');
        });
    }
};
