<?php

namespace App\Filament\Resources\Activities\Schemas;

use App\Filament\Resources\Activities\ActivityResource;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')
                    ->label(__('activities.created_at'))
                    ->dateTime(),
                TextEntry::make('causer.name')
                    ->label(__('activities.causer'))
                    ->placeholder(__('activities.no_causer')),
                TextEntry::make('event')
                    ->label(__('activities.event'))
                    ->formatStateUsing(fn (?string $state): string => ActivityResource::eventLabel($state)),
                TextEntry::make('subject_type')
                    ->label(__('activities.subject'))
                    ->state(fn (Activity $record): ?string => ActivityResource::subjectLabel($record))
                    ->placeholder('—'),
                TextEntry::make('properties.ip')
                    ->label(__('activities.ip'))
                    ->visible(fn (Activity $record): bool => filled($record->properties?->get('ip'))),
                TextEntry::make('properties.email')
                    ->label(__('activities.attempted_email'))
                    ->visible(fn (Activity $record): bool => filled($record->properties?->get('email'))),
                KeyValueEntry::make('properties.old')
                    ->label(__('activities.old'))
                    ->visible(fn (Activity $record): bool => filled($record->properties?->get('old')))
                    ->columnSpanFull(),
                KeyValueEntry::make('properties.attributes')
                    ->label(__('activities.attributes'))
                    ->visible(fn (Activity $record): bool => filled($record->properties?->get('attributes')))
                    ->columnSpanFull(),
            ]);
    }
}
