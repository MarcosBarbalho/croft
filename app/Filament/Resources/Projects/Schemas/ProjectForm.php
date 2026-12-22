<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Enums\PublicationStatus;
use App\Filament\Forms\Components\GalleryBuilder;
use App\Filament\Forms\Components\SuggestionsSection;
use App\Models\Post;
use App\Models\Project;
use App\Support\Pages\ImageField;
use App\Support\Value;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProjectForm
{
    /**
     * Texto do projeto: só formatação simples. Fotos e vídeos ficam na galeria.
     *
     * @var list<list<string>>
     */
    private const array TOOLBAR = [
        ['bold', 'italic', 'link'],
        ['h2', 'h3'],
        ['bulletList', 'orderedList'],
        ['undo', 'redo'],
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make(__('projects.sections.content'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('projects.title'))
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                    // Na edição o slug não muda sozinho, para não quebrar links já divulgados.
                                    if ($operation === 'create') {
                                        $set('slug', Str::slug((string) $state));
                                    }
                                }),
                            TextInput::make('slug')
                                ->label(__('projects.slug'))
                                ->helperText(__('projects.slug_help'))
                                ->required()
                                ->maxLength(255)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                ->unique(ignoreRecord: true),
                            Textarea::make('summary')
                                ->label(__('projects.summary'))
                                ->helperText(__('projects.summary_help'))
                                ->rows(3)
                                ->maxLength(300),
                            RichEditor::make('description')
                                ->label(__('projects.description'))
                                ->toolbarButtons(self::TOOLBAR)
                                ->fileAttachments(false),
                        ]),
                    Section::make(__('projects.sections.gallery'))
                        ->description(__('projects.gallery.help'))
                        ->schema([
                            GalleryBuilder::make('gallery'),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make(__('projects.sections.publication'))
                        ->schema([
                            ToggleButtons::make('status')
                                ->label(__('projects.status'))
                                ->options(PublicationStatus::class)
                                ->default(PublicationStatus::Draft)
                                ->inline()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                                    // Publicar sem data = publicar agora.
                                    if (self::isPublished($state) && blank($get('published_at'))) {
                                        $set('published_at', now()->format('Y-m-d H:i:s'));
                                    }
                                }),
                            DateTimePicker::make('published_at')
                                ->label(__('projects.published_at'))
                                ->helperText(__('projects.published_at_help'))
                                ->seconds(false)
                                ->required(fn (Get $get): bool => self::isPublished($get('status'))),
                        ]),
                    Section::make(__('projects.sections.facts'))
                        ->schema([
                            Select::make('category')
                                ->label(__('projects.category'))
                                ->options(ProjectCategory::class),
                            Select::make('situation')
                                ->label(__('projects.situation'))
                                ->options(ProjectSituation::class),
                            TextInput::make('location')
                                ->label(__('projects.location'))
                                ->placeholder(__('projects.location_help'))
                                ->maxLength(120),
                            TextInput::make('year')
                                ->label(__('projects.year'))
                                ->integer()
                                ->minValue(1950)
                                ->maxValue((int) date('Y') + 10),
                            TextInput::make('area')
                                ->label(__('projects.area'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(99999999),
                        ]),
                    Section::make(__('projects.sections.posts'))
                        ->schema([
                            self::relatedPosts(),
                        ]),
                    SuggestionsSection::make(),
                    Section::make(__('projects.sections.cover'))
                        ->schema([
                            // Coluna estreita: descrição e ponto focal um abaixo do outro.
                            ImageField::make('cover', __('projects.cover'), '2400 × 1600 px')->columns(1),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    /**
     * Posts associados ao projeto (a mesma ligação do campo "Projeto relacionado" do
     * post). Cada post tem um projeto só: escolher aqui tira o post do projeto anterior.
     * Salva post a post, para cada mudança entrar no log de auditoria.
     */
    private static function relatedPosts(): Select
    {
        return Select::make('related_posts')
            ->hiddenLabel()
            ->helperText(__('projects.posts_help'))
            ->multiple()
            ->searchable()
            ->preload()
            ->options(fn (?Project $record): array => Post::query()
                ->with('project:id,title')
                ->latest('published_at')
                ->get(['id', 'title', 'project_id'])
                ->mapWithKeys(fn (Post $post): array => [
                    $post->id => $post->project !== null && ! $post->project->is($record)
                        ? __('projects.post_in_other_project', ['post' => $post->title, 'project' => $post->project->title])
                        : $post->title,
                ])
                ->all())
            ->afterStateHydrated(function (Select $component, ?Project $record): void {
                $component->state($record?->posts()->pluck('id')->all() ?? []);
            })
            ->dehydrated(false)
            ->saveRelationshipsUsing(function (Project $record, mixed $state): void {
                $ids = array_map(fn (mixed $id): int => Value::int($id), is_array($state) ? $state : []);

                $record->posts()->whereNotIn('id', $ids)->get()->each(fn (Post $post) => $post->update(['project_id' => null]));
                Post::query()->whereKey($ids)->where(fn ($query) => $query->whereNull('project_id')->orWhere('project_id', '!=', $record->id))
                    ->get()->each(fn (Post $post) => $post->update(['project_id' => $record->id]));
            });
    }

    /**
     * O estado do campo pode vir como enum ou como string, conforme o momento do ciclo do Livewire.
     */
    private static function isPublished(mixed $state): bool
    {
        return $state === PublicationStatus::Published
            || $state === PublicationStatus::Published->value;
    }
}
