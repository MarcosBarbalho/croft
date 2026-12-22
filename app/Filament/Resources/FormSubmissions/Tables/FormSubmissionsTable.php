<?php

namespace App\Filament\Resources\FormSubmissions\Tables;

use App\Enums\SubmissionStatus;
use App\Enums\TrafficSource;
use App\Filament\Resources\FormSubmissions\Actions\ChangeStatusAction;
use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Models\FormSubmission;
use App\Support\Value;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FormSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('form'))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('submissions.fields.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('contact')
                    ->label(__('submissions.fields.contact'))
                    ->state(fn (FormSubmission $record): ?string => $record->contactName())
                    ->description(fn (FormSubmission $record): ?string => $record->contactEmail())
                    ->placeholder('—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::searchAnswers($query, $search)),
                TextColumn::make('category_name')
                    ->label(__('submissions.fields.category'))
                    ->placeholder(__('submissions.fields.other_category')),
                TextColumn::make('form.name')
                    ->label(__('submissions.fields.form'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source')
                    ->label(__('submissions.fields.source'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('city')
                    ->label(__('submissions.fields.place'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('submissions.fields.status'))
                    ->badge(),
                TextColumn::make('project_value')
                    ->label(__('submissions.fields.project_value'))
                    ->formatStateUsing(fn (?int $state): ?string => FormSubmissionResource::money($state))
                    ->placeholder('—')
                    ->alignEnd()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('submissions.fields.status'))
                    ->options(SubmissionStatus::class)
                    ->multiple(),
                SelectFilter::make('category_name')
                    ->label(__('submissions.fields.category'))
                    ->options(fn (): array => FormSubmission::query()->whereNotNull('category_name')->distinct()->orderBy('category_name')->pluck('category_name', 'category_name')->all())
                    ->multiple(),
                SelectFilter::make('form')
                    ->label(__('submissions.fields.form'))
                    ->relationship('form', 'name')
                    ->multiple(),
                SelectFilter::make('source')
                    ->label(__('submissions.fields.source'))
                    ->options(TrafficSource::class)
                    ->multiple(),
                Filter::make('stalled')
                    ->label(__('submissions.fields.stalled', ['days' => FormSubmission::STALLED_DAYS]))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereRaw('COALESCE(status_changed_at, created_at) < ?', [now()->subDays(FormSubmission::STALLED_DAYS)])),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label(__('submissions.fields.from')),
                        DatePicker::make('until')->label(__('submissions.fields.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, mixed $date): Builder => $query->whereDate('created_at', '>=', Value::string($date)))
                        ->when($data['until'] ?? null, fn (Builder $query, mixed $date): Builder => $query->whereDate('created_at', '<=', Value::string($date)))),
            ])
            ->recordUrl(fn (FormSubmission $record): string => FormSubmissionResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('changeStatus')
                        ->label(__('submissions.actions.change_status'))
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->schema([
                            ToggleButtons::make('status')
                                ->label(__('submissions.fields.status'))
                                ->options(SubmissionStatus::class)
                                ->inline()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $status = SubmissionStatus::from(ChangeStatusAction::statusValue($data['status']));
                            foreach ($records as $record) {
                                if ($record instanceof FormSubmission) {
                                    $record->moveTo($status, $record->project_value);
                                }
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Busca no texto das respostas. O JSON guarda acentos escapados (\u00e9), então
     * procura também pela forma escapada do termo.
     *
     * @param  Builder<FormSubmission>  $query
     * @return Builder<FormSubmission>
     */
    private static function searchAnswers(Builder $query, string $search): Builder
    {
        $escaped = str_replace('\\', '\\\\', trim((string) json_encode($search), '"'));

        return $query->where(fn (Builder $query): Builder => $query
            ->where('data', 'like', '%'.$search.'%')
            ->orWhere('data', 'like', '%'.$escaped.'%'));
    }
}
