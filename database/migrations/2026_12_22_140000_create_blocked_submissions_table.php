<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Envios do Contato barrados pela proteção (isca, limite por hora, Turnstile), sem
 * IP nem respostas: só o motivo, a categoria, o aparelho e o país, para o painel
 * mostrar a proteção funcionando.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('reason', 20);
            $table->string('category')->nullable();
            $table->string('device', 10)->nullable();
            $table->char('country', 2)->nullable();
            $table->timestamp('created_at');

            $table->index(['reason', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_submissions');
    }
};
