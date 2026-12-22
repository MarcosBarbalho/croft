<?php

namespace Database\Seeders;

use App\Enums\FocalPoint;
use App\Settings\AppearanceSettings;
use App\Settings\ArchitectSettings;
use App\Settings\ContactSettings;
use App\Settings\LayoutSettings;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;

/**
 * Escritório, arquiteto e contato fictícios.
 */
class SiteSettingsSeeder extends Seeder
{
    public function run(SeedImages $images): void
    {
        app(AppearanceSettings::class)->fill(['site_name' => 'Croft Arquitetura'])->save();

        app(ArchitectSettings::class)->fill([
            'name' => 'Rafael Moreira',
            'role' => 'Arquiteto e urbanista',
            'registration' => 'CAU A142857-3',
            'short_bio' => 'Arquiteto e urbanista, fundador do Croft. Acompanha pessoalmente cada projeto, da primeira conversa à entrega da obra.',
            // Só o retrato representa o arquiteto (as outras fotos com pessoas são da equipe ou da obra).
            'photo' => $images->section($images->one(['portrait']), 'Retrato de Rafael Moreira, arquiteto de barba e blazer escuro, no escritório', FocalPoint::Top),
        ])->save();

        app(ContactSettings::class)->fill([
            'email' => 'contato@croftarquitetura.com.br',
            'client_area_url' => 'https://projetos.croftarquitetura.com.br',
            'social_links' => [
                ['network' => 'instagram', 'url' => 'https://www.instagram.com/croftarquitetura', 'label' => null, 'visible' => true, 'icon' => null],
                ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/company/croftarquitetura', 'label' => null, 'visible' => true, 'icon' => null],
                ['network' => 'pinterest', 'url' => 'https://www.pinterest.com/croftarquitetura', 'label' => null, 'visible' => true, 'icon' => null],
            ],
        ])->save();

        app(LayoutSettings::class)->fill([
            'footer_note' => 'Arquitetura residencial, comercial e de interiores. São Paulo e região.',
        ])->save();
    }
}
