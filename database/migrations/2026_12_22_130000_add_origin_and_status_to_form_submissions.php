<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Respostas ganham a origem da visita (do mesmo dia, pelo hash do visitante) e o
 * acompanhamento da triagem: status, quando saiu de "Novo" e anotações internas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->string('status', 20)->default('new')->after('category_name');
            $table->timestamp('status_changed_at')->nullable()->after('status');
            // Primeira resposta do escritório: quando o status saiu de "Novo".
            $table->timestamp('contacted_at')->nullable()->after('status_changed_at');

            $table->string('source', 20)->nullable()->after('ip');
            $table->string('referrer_host')->nullable()->after('source');
            $table->string('utm_source', 100)->nullable()->after('referrer_host');
            $table->string('utm_medium', 100)->nullable()->after('utm_source');
            $table->string('utm_campaign', 100)->nullable()->after('utm_medium');
            $table->string('landing_path')->nullable()->after('utm_campaign');
            $table->unsignedSmallInteger('pages_viewed')->nullable()->after('landing_path');
            $table->unsignedInteger('minutes_to_submit')->nullable()->after('pages_viewed');
            $table->string('device', 10)->nullable()->after('minutes_to_submit');
            $table->char('country', 2)->nullable()->after('device');
            $table->string('city', 100)->nullable()->after('country');

            $table->index(['status', 'created_at']);
            $table->index(['source', 'created_at']);
        });

        Schema::create('submission_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_notes');

        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['source', 'created_at']);
            $table->dropColumn([
                'status', 'status_changed_at', 'contacted_at', 'source', 'referrer_host', 'utm_source', 'utm_medium',
                'utm_campaign', 'landing_path', 'pages_viewed', 'minutes_to_submit', 'device', 'country', 'city',
            ]);
        });
    }
};
