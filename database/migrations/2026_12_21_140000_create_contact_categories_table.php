<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Categorias do Contato (Residencial, Reforma…): o visitante escolhe uma e vê o
     * formulário ligado a ela. Um formulário pode servir a várias categorias; sem
     * formulário próprio, a categoria usa o formulário padrão (contact.form_id).
     * A categoria passa a ser o "tipo do pedido" das respostas.
     */
    public function up(): void
    {
        Schema::create('contact_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // Excluir um formulário de vez devolve a categoria ao formulário padrão.
            $table->foreignId('form_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::table('form_submissions', function (Blueprint $table) {
            // restrict: categoria com respostas só pode ser ocultada.
            $table->foreignId('contact_category_id')->nullable()->after('form_version')->constrained()->restrictOnDelete();
            // Cópia do nome no envio, para o histórico não mudar se a categoria for renomeada.
            $table->string('category_name')->nullable()->after('contact_category_id');
            $table->timestamp('consented_at')->nullable()->after('ip');

            $table->index('category_name');
        });

        // A marcação "tipo do pedido" sai das perguntas: a categoria faz esse papel.
        DB::table('forms')->orderBy('id')->each(function (object $form): void {
            $groups = json_decode(is_string($form->groups) ? $form->groups : '[]', true);
            $groups = array_map(function (mixed $group): mixed {
                if (! is_array($group) || ! is_array($group['fields'] ?? null)) {
                    return $group;
                }

                $group['fields'] = array_map(
                    fn (mixed $field): mixed => is_array($field) ? array_diff_key($field, ['request_type' => true]) : $field,
                    $group['fields'],
                );

                return $group;
            }, is_array($groups) ? $groups : []);

            DB::table('forms')->where('id', $form->id)->update(['groups' => json_encode($groups)]);
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contact_category_id');
            $table->dropIndex(['category_name']);
            $table->dropColumn(['category_name', 'consented_at']);
        });

        Schema::dropIfExists('contact_categories');
    }
};
