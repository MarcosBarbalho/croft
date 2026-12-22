<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\PublicationStatus;
use App\Models\Post;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label(__('posts.cover'))
                    ->collection(Post::COVER)
                    ->conversion('thumb')
                    ->imageWidth(64)
                    ->imageHeight(40),
                TextColumn::make('title')
                    ->label(__('posts.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status')
                    ->label(__('posts.status'))
                    ->badge()
                    ->formatStateUsing(fn (PublicationStatus $state, Post $record): string => $record->isScheduled()
                        ? __('publication.scheduled')
                        : $state->getLabel())
                    ->color(fn (PublicationStatus $state, Post $record): string => match (true) {
                        $record->isScheduled() => 'info',
                        $state === PublicationStatus::Published => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label(__('posts.published_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('project.title')
                    ->label(__('posts.project'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('tags.name')
                    ->label(__('posts.tags'))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label(__('posts.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('posts.status'))
                    ->options(PublicationStatus::class),
                TrashedFilter::make(),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['tags', 'project:id,title']))
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
