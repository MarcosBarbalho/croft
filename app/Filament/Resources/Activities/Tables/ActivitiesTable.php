<?php

namespace App\Filament\Resources\Activities\Tables;

use App\Filament\Resources\Activities\ActivityResource;
use App\Listeners\LogAuthenticationActivity;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('activities.created_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label(__('activities.causer'))
                    ->placeholder(__('activities.no_causer'))
                    ->searchable(),
                TextColumn::make('event')
                    ->label(__('activities.event'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivityResource::eventLabel($state)),
                TextColumn::make('subject_type')
                    ->label(__('activities.subject'))
                    ->state(fn (Activity $record): ?string => ActivityResource::subjectLabel($record))
                    ->placeholder('—'),
                TextColumn::make('properties.ip')
                    ->label(__('activities.ip'))
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label(__('activities.log_name'))
                    ->options([
                        LogAuthenticationActivity::LOG_NAME => __('activities.logs.auth'),
                        'default' => __('activities.logs.default'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
