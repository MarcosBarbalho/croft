<?php

namespace App\Filament\Forms\Components;

use App\Models\Post;
use App\Models\Project;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;

/**
 * Seção "Sugestões" do post e do projeto: até 3 posts e 3 projetos afins (mesmo
 * tema, material ou tipo), sem relação direta. Aparecem em "Veja também".
 */
final class SuggestionsSection
{
    /** Máximo de sugestões de cada tipo. */
    public const int MAX_ITEMS = 3;

    public static function make(): Section
    {
        return Section::make(__('suggestions.title'))
            ->description(__('suggestions.description'))
            ->collapsible()
            ->schema([
                Select::make('suggested_post_ids')
                    ->label(__('suggestions.posts'))
                    ->multiple()
                    ->searchable()
                    ->maxItems(self::MAX_ITEMS)
                    ->options(fn (?Model $record): array => Post::query()
                        ->when($record instanceof Post, fn ($query) => $query->whereKeyNot($record?->getKey()))
                        ->latest('published_at')
                        ->pluck('title', 'id')
                        ->all()),
                Select::make('suggested_project_ids')
                    ->label(__('suggestions.projects'))
                    ->multiple()
                    ->searchable()
                    ->maxItems(self::MAX_ITEMS)
                    ->options(fn (?Model $record): array => Project::query()
                        ->when($record instanceof Project, fn ($query) => $query->whereKeyNot($record?->getKey()))
                        ->orderBy('title')
                        ->pluck('title', 'id')
                        ->all()),
            ]);
    }
}
