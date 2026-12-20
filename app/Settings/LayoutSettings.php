<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Partes comuns a todas as páginas: páginas ligadas, nomes no menu, rodapé e o
 * bloco final de contato.
 */
class LayoutSettings extends Settings
{
    public bool $projects_enabled;

    public bool $blog_enabled;

    public bool $about_enabled;

    public string $nav_home;

    public string $nav_projects;

    public string $nav_blog;

    public string $nav_about;

    public string $nav_contact;

    public ?string $footer_note;

    public bool $final_cta_visible;

    public string $final_cta_eyebrow;

    public string $final_cta_title;

    public string $final_cta_button;

    public static function group(): string
    {
        return 'layout';
    }

    /**
     * Páginas que o cliente pode desligar. Home, Contato e Privacidade ficam sempre no ar.
     *
     * @return array<string, string> página => propriedade
     */
    public static function toggleablePages(): array
    {
        return [
            'projects' => 'projects_enabled',
            'blog' => 'blog_enabled',
            'about' => 'about_enabled',
        ];
    }

    public function isEnabled(string $page): bool
    {
        $property = self::toggleablePages()[$page] ?? null;

        return $property === null || $this->{$property};
    }

    /**
     * Itens do menu principal, sem as páginas desligadas. "Contato" vira botão no desktop.
     *
     * @return list<array{route: string, active: string, label: string, cta: bool}>
     */
    public function navigation(): array
    {
        $items = [
            ['page' => 'home', 'route' => 'home', 'active' => 'home', 'label' => $this->nav_home],
            ['page' => 'projects', 'route' => 'projects.index', 'active' => 'projects.*', 'label' => $this->nav_projects],
            ['page' => 'blog', 'route' => 'posts.index', 'active' => 'posts.*', 'label' => $this->nav_blog],
            ['page' => 'about', 'route' => 'about', 'active' => 'about', 'label' => $this->nav_about],
            ['page' => 'contact', 'route' => 'contact', 'active' => 'contact', 'label' => $this->nav_contact],
        ];

        $navigation = collect($items)
            ->filter(fn (array $item): bool => $this->isEnabled($item['page']))
            ->map(fn (array $item): array => [
                'route' => $item['route'],
                'active' => $item['active'],
                'label' => $item['label'],
                'cta' => $item['page'] === 'contact',
            ])
            ->all();

        return array_values($navigation);
    }
}
