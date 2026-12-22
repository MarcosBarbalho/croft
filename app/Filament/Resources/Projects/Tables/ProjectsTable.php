<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectCategory;
use App\Enums\ProjectSituation;
use App\Enums\PublicationStatus;
use App\Models\Project;
use App\Support\Images\SectionImage;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('posts:id,project_id,title'))
            ->columns([
                ImageColumn::make('cover')
                    ->label(__('projects.cover'))
                    ->state(fn (Project $record): ?string => SectionImage::smallestUrl($record->cover))
                    ->imageWidth(64)
                    ->imageHeight(40),
                TextColumn::make('title')
                    ->label(__('projects.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status')
                    ->label(__('projects.status'))
                    ->badge()
                    ->formatStateUsing(fn (PublicationStatus $state, Project $record): string => $record->isScheduled()
                        ? __('publication.scheduled')
                        : $state->getLabel())
                    ->color(fn (PublicationStatus $state, Project $record): string => match (true) {
                        $record->isScheduled() => 'info',
                        $state === PublicationStatus::Published => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('category')
                    ->label(__('projects.category'))
                    ->placeholder('—'),
                TextColumn::make('situation')
                    ->label(__('projects.situation'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('posts.title')
                    ->label(__('projects.sections.posts'))
                    ->badge()
                    ->color('gray')
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('published_at')
                    ->label(__('projects.published_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('updated_at')
                    ->label(__('projects.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('projects.status'))
                    ->options(PublicationStatus::class),
                SelectFilter::make('category')
                    ->label(__('projects.category'))
                    ->options(ProjectCategory::class),
                SelectFilter::make('situation')
                    ->label(__('projects.situation'))
                    ->options(ProjectSituation::class),
                TrashedFilter::make(),
            ])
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
