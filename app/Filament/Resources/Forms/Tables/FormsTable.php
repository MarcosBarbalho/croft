<?php

namespace App\Filament\Resources\Forms\Tables;

use App\Models\ContactCategory;
use App\Models\Form;
use App\Settings\ContactSettings;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FormsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('categories'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('forms.name'))
                    ->searchable(),
                TextColumn::make('usage')
                    ->label(__('forms.in_use'))
                    ->state(fn (Form $record): array => self::usage($record))
                    ->placeholder(__('forms.not_in_use'))
                    ->badge(),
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

    /**
     * Onde o formulário aparece no Contato: "Padrão" e/ou as categorias ligadas a ele.
     *
     * @return list<string>
     */
    private static function usage(Form $form): array
    {
        $usage = app(ContactSettings::class)->form_id === $form->id ? [__('forms.default_form')] : [];

        return [...$usage, ...$form->categories->map(fn (ContactCategory $category): string => $category->name)->values()->all()];
    }
}
