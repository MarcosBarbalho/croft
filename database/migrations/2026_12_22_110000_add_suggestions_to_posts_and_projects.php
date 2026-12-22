<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sugestões: posts e projetos afins (sem relação direta), escolhidos à mão e em
 * ordem, mostrados em "Veja também". Guardados como listas de ids.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['posts', 'projects'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->json('suggested_post_ids')->nullable();
                $table->json('suggested_project_ids')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['posts', 'projects'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn(['suggested_post_ids', 'suggested_project_ids']);
            });
        }
    }
};
