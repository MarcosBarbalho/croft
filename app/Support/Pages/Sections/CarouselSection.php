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
 * Carrossel em tela cheia no topo da home: fotos com legenda e link opcional para um projeto.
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
                ->itemLabel(fn (array $state): ?string => Value::nullableString($state['caption'] ?? null))
                ->schema([
                    ImageField::make('image', __('pages.fields.photo'), '2400 × 1600 px', required: true),
                    TextInput::make('caption')
                        ->label(__('pages.fields.caption'))
                        ->maxLength(120),
                    Select::make('project_id')
                        ->label(__('pages.fields.project_link'))
                        ->helperText(__('pages.fields.project_link_help'))
                        ->options(fn (): array => Project::published()->latest('published_at')->pluck('title', 'id')->all())
                        ->searchable(),
                ]),
        ];
    }

    public function emptyContent(): array
    {
        return ['slides' => []];
    }

    public function viewData(array $content): array
    {
        $slides = collect(is_array($content['slides'] ?? null) ? $content['slides'] : [])
            ->filter(fn (mixed $slide): bool => is_array($slide))
            ->map(fn (array $slide): array => [
                'image' => SectionImage::resolve($slide['image'] ?? null),
                'caption' => is_string($slide['caption'] ?? null) ? $slide['caption'] : null,
                'project_id' => is_numeric($slide['project_id'] ?? null) ? (int) $slide['project_id'] : null,
            ])
            ->filter(fn (array $slide): bool => $slide['image'] !== null)
            ->take(self::MAX_SLIDES)
            ->values();

        // Link só para projetos publicados (um projeto despublicado depois não quebra o slide).
        $projects = Project::published()
            ->whereIn('id', $slides->pluck('project_id')->filter())
            ->pluck('slug', 'id');

        return [
            'slides' => $slides->map(fn (array $slide): array => [
                'image' => $slide['image'],
                'caption' => $slide['caption'],
                'url' => isset($projects[$slide['project_id']]) ? route('projects.show', $projects[$slide['project_id']]) : null,
            ])->all(),
        ];
    }
}
