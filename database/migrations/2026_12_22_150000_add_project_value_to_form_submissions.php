<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Valor do projeto (em centavos), informado ao marcar a resposta como Fechada.
 * Alimenta o valor fechado e o ticket médio do dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('project_value')->nullable()->after('contacted_at');
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropColumn('project_value');
        });
    }
};
