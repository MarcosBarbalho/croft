<?php

namespace App\Support\Pages\Sections;

use App\Models\Project;
use App\Support\Images\SectionImage;
use App\Support\Pages\ImageField;
use App\Support\Value;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/**
 * Carrossel em tela cheia no topo da home. Cada foto pode apontar para um projeto:
 * título e linha de cima vêm dele quando não forem preenchidos.
 */
class CarouselSection extends SectionType
{
    public const int MAX_SLIDES = 6;

    public function view(): string
    {
        return 'sections.carousel';
    }

    public function fields(): array
    {
        return [
            Repeater::make('slides')
                ->label(__('pages.fields.slides'))
                ->helperText(__('pages.fields.slides_help', ['max' => self::MAX_SLIDES]))
                ->addActionLabel(__('pages.fields.add_slide'))
                ->maxItems(self::MAX_SLIDES)
                ->reorderable()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => Value::nullableString($state['title'] ?? null))
                ->schema([
                    ImageField::make('image', __('pages.fields.photo'), '2400 × 1600 px', required: true),
                    Select::make('project_id')
                        ->label(__('pages.fields.project_link'))
                        ->helperText(__('pages.fields.project_link_help'))
                        ->options(fn (): array => Project::published()->latest('published_at')->pluck('title', 'id')->all())
                        ->searchable(),
                    TextInput::make('eyebrow')
                        ->label(__('pages.fields.eyebrow'))
                        ->helperText(__('pages.fields.slide_from_project'))
                        ->maxLength(60),
                    TextInput::make('title')
                        ->label(__('pages.fields.title'))
                        ->helperText(__('pages.fields.slide_from_project'))
                        ->maxLength(80),
                ]),
            TextInput::make('link_label')->label(__('pages.fields.slide_link_label'))->required()->maxLength(30),
            TextInput::make('scroll_label')->label(__('pages.fields.scroll_label'))->required()->maxLength(40),
        ];
    }

    public function emptyContent(): array
    {
        return ['slides' => [], 'link_label' => null, 'scroll_label' => null];
    }

    public function viewData(array $content): array
    {
        $slides = collect(is_array($content['slides'] ?? null) ? $content['slides'] : [])
            ->filter(fn (mixed $slide): bool => is_array($slide))
            ->map(fn (array $slide): array => [
                'image' => SectionImage::resolve($slide['image'] ?? null),
                'eyebrow' => Value::nullableString($slide['eyebrow'] ?? null),
                'title' => Value::nullableString($slide['title'] ?? null),
                'project_id' => is_numeric($slide['project_id'] ?? null) ? (int) $slide['project_id'] : null,
            ])
            ->filter(fn (array $slide): bool => $slide['image'] !== null)
            ->take(self::MAX_SLIDES)
            ->values();

        // Só projetos publicados (um projeto despublicado depois não quebra o slide).
        $projects = Project::published()->whereIn('id', $slides->pluck('project_id')->filter())->get()->keyBy('id');

        return [
            ...$content,
            'slides' => $slides->map(function (array $slide) use ($projects): array {
                $project = $projects->get($slide['project_id']);

                return [
                    'image' => $slide['image'],
                    'eyebrow' => $slide['eyebrow'] ?? $project?->meta(),
                    'title' => $slide['title'] ?? $project?->title,
                    'url' => $project ? route('projects.show', $project->slug) : null,
                ];
            })->all(),
        ];
    }
}
