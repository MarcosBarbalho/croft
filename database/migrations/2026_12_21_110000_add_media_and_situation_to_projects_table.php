<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Capa e galeria ficam no próprio projeto (JSON, como as fotos das páginas),
     * para ter texto alternativo, legenda e ponto focal por foto. O destaque manual
     * sai: a home destaca o projeto mais recente.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // ['path' => ..., 'alt' => ..., 'focus' => ...]
            $table->json('cover')->nullable()->after('description');
            // Itens do Builder do Filament: [['type' => 'photo'|'video', 'data' => [...]], ...]
            $table->json('gallery')->nullable()->after('cover');
            $table->string('situation', 30)->nullable()->after('category');
            $table->dropColumn('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['cover', 'gallery', 'situation']);
            $table->boolean('is_featured')->default(false);
        });
    }
};
