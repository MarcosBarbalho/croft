<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Lista de campos: [{key, label, type, required, options}].
            $table->json('fields');
            $table->string('notification_email')->nullable();
            // Incrementada a cada mudança em `fields`.
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            // restrict: formulário com respostas não pode ser excluído de vez.
            $table->foreignId('form_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('form_version');
            // Cópia dos campos no momento do envio: [{key, label, value}].
            $table->json('data');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['form_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('forms');
    }
};
