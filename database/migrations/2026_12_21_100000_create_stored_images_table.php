<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Imagens já processadas, pelo hash do arquivo enviado: o mesmo arquivo enviado
     * de novo reaproveita os WebP existentes em vez de gravar outra cópia.
     */
    public function up(): void
    {
        Schema::create('stored_images', function (Blueprint $table) {
            $table->id();
            // Tipo de processamento (pasta): "pages" (3 tamanhos) ou "content" (1 tamanho).
            $table->string('kind', 20);
            $table->char('hash', 64);
            $table->string('path');
            $table->timestamps();

            $table->unique(['kind', 'hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_images');
    }
};
