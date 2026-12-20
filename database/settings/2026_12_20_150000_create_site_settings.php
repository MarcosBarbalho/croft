<?php

use App\Enums\ThemePreset;
use App\Support\Value;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Valores iniciais das configurações globais: o conteúdo e as cores atuais do site.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.site_name', Value::string(config('app.name'), 'Croft'));
        $this->migrator->add('appearance.logo', null);
        $this->migrator->add('appearance.favicon', null);

        foreach (ThemePreset::Concrete->colors() as $field => $color) {
            $this->migrator->add("appearance.{$field}", $color);
        }

        $this->migrator->add('contact.email', null);
        $this->migrator->add('contact.client_area_url', null);
        $this->migrator->add('contact.social_links', []);

        $this->migrator->add('layout.projects_enabled', true);
        $this->migrator->add('layout.blog_enabled', true);
        $this->migrator->add('layout.about_enabled', true);
        $this->migrator->add('layout.nav_home', 'Início');
        $this->migrator->add('layout.nav_projects', 'Projetos');
        $this->migrator->add('layout.nav_blog', 'Blog');
        $this->migrator->add('layout.nav_about', 'Sobre');
        $this->migrator->add('layout.nav_contact', 'Contato');
        $this->migrator->add('layout.footer_note', null);
        $this->migrator->add('layout.final_cta_visible', true);
        $this->migrator->add('layout.final_cta_eyebrow', 'Contato');
        $this->migrator->add('layout.final_cta_title', 'Vamos conversar sobre o seu projeto?');
        $this->migrator->add('layout.final_cta_button', 'Iniciar conversa');
    }
};
