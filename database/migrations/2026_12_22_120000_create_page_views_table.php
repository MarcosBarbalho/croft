<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estatísticas de visitas próprias, sem cookies e sem IP: cada página aberta por
 * uma pessoa (robôs e usuários do painel ficam de fora). O visitante é um hash que
 * muda todo dia, o que permite contar visitantes e ligar as páginas de um mesmo dia
 * sem identificar ninguém.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table): void {
            $table->id();
            $table->string('visitor', 64);
            $table->string('path');
            $table->string('route')->nullable();
            // Origem: a de quem chegou de fora (ou "internal", navegando no próprio site).
            $table->string('source', 20);
            $table->string('referrer_host')->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('device', 10);
            $table->string('browser', 30)->nullable();
            $table->string('os', 30)->nullable();
            $table->char('country', 2)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->timestamp('created_at');

            $table->index('created_at');
            $table->index(['visitor', 'created_at']);
            $table->index(['route', 'created_at']);
            $table->index(['source', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
