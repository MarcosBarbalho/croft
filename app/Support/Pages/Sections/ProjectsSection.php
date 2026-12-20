<?php

namespace App\Support\Pages\Sections;

use App\Models\Project;
use App\Settings\LayoutSettings;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Projetos mais recentes do portfólio. Some quando a página de projetos está desligada.
 */
class ProjectsSection extends SectionType
{
    public const int LIMIT = 4;

    public function view(): string
    {
        return 'sections.projects';
    }

    public function fields(): array
    {
        return [
            TextInput::make('eyebrow')->label(__('pages.fields.eyebrow'))->maxLength(40),
            TextInput::make('title')->label(__('pages.fields.title'))->required()->maxLength(120),
            Textarea::make('intro')->label(__('pages.fields.intro'))->rows(2)->maxLength(300),
            TextInput::make('link_label')->label(__('pages.fields.link_label'))->required()->maxLength(40),
        ];
    }

    public function emptyContent(): array
    {
        return ['eyebrow' => null, 'title' => null, 'intro' => null, 'link_label' => null];
    }

    public function isAvailable(): bool
    {
        return app(LayoutSettings::class)->projects_enabled;
    }

    public function viewData(array $content): array
    {
        return [
            ...$content,
            'projects' => Project::published()->latest('published_at')->take(self::LIMIT)->get(),
        ];
    }
}
