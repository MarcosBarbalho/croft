<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Histórico de combinações de cores (começa vazio; as cores atuais entram na primeira troca).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('color_history.palettes', []);
    }
};
