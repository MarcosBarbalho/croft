<?php

use App\Support\Pages\ImageField;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Dados do arquiteto responsável (bloco global).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('architect.name', 'Nome do arquiteto');
        $this->migrator->add('architect.role', 'Arquiteto e urbanista');
        $this->migrator->add('architect.registration', 'CAU A000000-0');
        $this->migrator->add('architect.short_bio', 'Arquiteto e urbanista. Acompanha pessoalmente cada projeto, da primeira conversa à entrega da obra.');
        $this->migrator->add('architect.photo', ImageField::empty());
    }
};
