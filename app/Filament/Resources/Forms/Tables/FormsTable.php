<?php

namespace App\Filament\Resources\Forms\Tables;

use App\Models\Form;
use App\Settings\ContactSettings;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class FormsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('forms.name'))
                    ->searchable(),
                IconColumn::make('in_use')
                    ->label(__('forms.in_use'))
                    ->state(fn (Form $record): bool => app(ContactSettings::class)->form_id === $record->id)
                    ->boolean(),
                TextColumn::make('fields_count')
                    ->label(__('forms.fields_count'))
                    ->state(fn (Form $record): int => count($record->fields())),
                TextColumn::make('submissions_count')
                    ->label(__('forms.submissions_count'))
                    ->counts('submissions')
                    ->sortable(),
                TextColumn::make('version')
                    ->label(__('forms.version'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('forms.updated_at'))
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ]);
    }
}
