<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\PublicationStatus;
use App\Filament\Forms\Components\SuggestionsSection;
use App\Models\Post;
use App\Support\RichContent;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PostForm
{
    /**
     * Ferramentas do editor: só o que o layout do blog estiliza. Imagens e vídeos
     * entram pelos blocos (botão "customBlocks"), nunca como HTML colado.
     *
     * @var list<list<string>>
     */
    private const array TOOLBAR = [
        ['bold', 'italic', 'highlight', 'link'],
        ['h2', 'h3'],
        ['bulletList', 'orderedList', 'blockquote'],
        ['customBlocks'],
        ['undo', 'redo'],
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make(__('posts.sections.content'))
                        ->schema([
                            TextInput::make('title')
                                ->label(__('posts.title'))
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
                                ->label(__('posts.slug'))
                                ->helperText(__('posts.slug_help'))
                                ->required()
                                ->maxLength(255)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                ->unique(ignoreRecord: true),
                            Textarea::make('excerpt')
                                ->label(__('posts.excerpt'))
                                ->helperText(__('posts.excerpt_help'))
                                ->rows(3)
                                ->maxLength(300),
                            RichEditor::make('content')
                                ->label(__('posts.content'))
                                ->toolbarButtons(self::TOOLBAR)
                                ->fileAttachments(false)
                                ->customBlocks(RichContent::blocks()),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make(__('posts.sections.publication'))
                        ->schema([
                            ToggleButtons::make('status')
                                ->label(__('posts.status'))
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
                                ->label(__('posts.published_at'))
                                ->helperText(__('posts.published_at_help'))
                                ->seconds(false)
                                ->required(fn (Get $get): bool => self::isPublished($get('status'))),
                            Select::make('tags')
                                ->label(__('posts.tags'))
                                ->relationship('tags', 'name')
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->label(__('tags.name'))
                                        ->required()
                                        ->maxLength(50)
                                        ->unique('tags', 'name'),
                                ]),
                            Select::make('project_id')
                                ->label(__('posts.project'))
                                ->helperText(__('posts.project_help'))
                                ->relationship('project', 'title')
                                ->searchable()
                                ->preload(),
                        ]),
                    SuggestionsSection::make(),
                    Section::make(__('posts.sections.cover'))
                        ->schema([
                            SpatieMediaLibraryFileUpload::make('cover')
                                ->hiddenLabel()
                                ->collection(Post::COVER)
                                ->conversion('card')
                                ->image()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                ->maxSize(12288)
                                ->helperText(__('posts.cover_help')),
                        ]),
                    Section::make(__('posts.sections.seo'))
                        ->schema([
                            Textarea::make('meta_description')
                                ->label(__('posts.meta_description'))
                                ->helperText(__('posts.meta_description_help'))
                                ->rows(3)
                                ->maxLength(160),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ]);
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
